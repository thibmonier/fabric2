<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\ChiffresBuLecture;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Periode;
use App\Statistiques\Domain\ProjetCarnet;
use App\Statistiques\Domain\ProjetValorise;
use App\Statistiques\Domain\Quantite;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Agrégats des mois demandés en cinq requêtes (staffing et temps, projets valorisés, carnet, facturation, fraîcheur), chacune jointe aux mois une seule fois :
 * pas de sous-requête corrélée dans le SELECT (JIT de PostgreSQL, rétro du sprint 5).
 *
 * shortcut: pas de table de faits mensuels ; tout se lit dans les tables sources à chaque appel (mesuré sous 200 ms par ChiffresBuLectureTest).
 * À reprendre dans fait_quotidien_personne si la lecture dépasse ce budget. Congés comptés par semaine dont le lundi tombe dans la période.
 */
#[AsAlias(ChiffresBuLecture::class)]
final readonly class DbalChiffresBuLecture implements ChiffresBuLecture
{
    private const string STAFFING = <<<'SQL'
        WITH mois AS (%s),
        temps_mois AS (
            SELECT m.rang, SUM(t.jours) FILTER (WHERE t.facturable) AS facturables, COUNT(DISTINCT t.collaborateur_id) AS personnes
            FROM mois m JOIN temps t ON t.jour BETWEEN m.debut AND m.fin GROUP BY m.rang
        ), conges AS (
            SELECT m.rang, SUM(a.jours) AS jours
            FROM mois m JOIN absence a ON a.semaine BETWEEN m.debut AND m.fin JOIN collaborateur c ON c.id = a.collaborateur_id AND c.facturable GROUP BY m.rang
        ), affectes AS (
            SELECT m.rang, SUM(a.jours) AS jours, COUNT(DISTINCT a.semaine) AS semaines
            FROM mois m JOIN affectation a ON a.semaine BETWEEN m.debut AND m.fin JOIN collaborateur c ON c.id = a.collaborateur_id AND c.facturable GROUP BY m.rang
        ), conges_staffes AS (
            SELECT m.rang, SUM(b.jours) AS jours
            FROM mois m JOIN absence b ON b.semaine BETWEEN m.debut AND m.fin JOIN collaborateur c ON c.id = b.collaborateur_id AND c.facturable
            WHERE EXISTS (SELECT 1 FROM affectation a WHERE a.semaine = b.semaine)
            GROUP BY m.rang
        ), facturables AS (SELECT COUNT(*) AS n, COALESCE(SUM(capacite_hebdo_jours), 0) AS capacite FROM collaborateur WHERE facturable)
        SELECT m.rang, t.facturables::text AS jours_facturables, COALESCE(t.personnes, 0) AS personnes, COALESCE(c.jours, 0)::text AS conges, a.jours::text AS affectes,
               CASE WHEN f.n > 0 THEN (f.n * m.ouvres - COALESCE(c.jours, 0))::text END AS disponible,
               CASE WHEN a.semaines > 0 THEN (f.capacite * a.semaines - COALESCE(cs.jours, 0))::text END AS disponible_staffe
        FROM mois m CROSS JOIN facturables f
        LEFT JOIN temps_mois t ON t.rang = m.rang LEFT JOIN conges c ON c.rang = m.rang LEFT JOIN affectes a ON a.rang = m.rang LEFT JOIN conges_staffes cs ON cs.rang = m.rang
        SQL;

    private const string PROJETS = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang, p.montant_contrat::text AS montant, b.budget::text AS budget, SUM(t.jours)::text AS jours,
               CASE WHEN COUNT(*) FILTER (WHERE tarif.cout_journalier IS NULL) = 0 THEN ROUND(SUM(t.jours * tarif.cout_journalier), 2)::text END AS cout
        FROM mois m
        JOIN temps t ON t.jour BETWEEN m.debut AND m.fin AND t.facturable
        JOIN projet p ON p.id = t.projet_id AND p.montant_contrat IS NOT NULL
        JOIN (SELECT projet_id, SUM(budget_jours) AS budget FROM lot GROUP BY projet_id) b ON b.projet_id = p.id AND b.budget > 0
        JOIN collaborateur c ON c.id = t.collaborateur_id
        LEFT JOIN LATERAL (
            SELECT cp.cout_journalier FROM cout_profil cp WHERE cp.profil_code = c.profil_code AND cp.valable_du <= t.jour ORDER BY cp.valable_du DESC LIMIT 1
        ) tarif ON TRUE
        GROUP BY m.rang, p.id, p.montant_contrat, b.budget
        ORDER BY m.rang, p.id
        SQL;

    private const string CARNET = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang, p.montant_contrat::text AS montant, COALESCE(f.consomme_jours, 0)::text AS consomme, f.raf_jours::text AS reste
        FROM mois m
        CROSS JOIN projet p
        LEFT JOIN LATERAL (
            SELECT consomme_jours, raf_jours FROM fait_quotidien_projet WHERE projet_id = p.id AND jour <= m.fin ORDER BY jour DESC LIMIT 1
        ) f ON TRUE
        WHERE p.montant_contrat IS NOT NULL AND (p.debut IS NULL OR p.debut <= m.fin)
        ORDER BY m.rang, p.id
        SQL;

    private const string FACTURATION = <<<'SQL'
        WITH mois AS (%s)
        SELECT m.rang, SUM(e.montant)::text AS facture
        FROM mois m JOIN echeance e ON e.date_facturation BETWEEN m.debut AND m.fin AND e.statut IN ('facturee', 'encaissee')
        GROUP BY m.rang
        SQL;

    private const array SOURCES = ['temps', 'affectations', 'absences', 'echeances'];

    public function __construct(private Connection $connexion) {}

    public function chiffres(array $periodes): array
    {
        if ([] === $periodes) {
            return [];
        }
        [$mois, $parametres] = self::mois($periodes);
        $staffing = $this->lignes(self::STAFFING, $mois, $parametres);
        $projets = $this->parRang(self::PROJETS, $mois, $parametres);
        $carnet = $this->parRang(self::CARNET, $mois, $parametres);
        $facture = array_column($this->lignes(self::FACTURATION, $mois, $parametres), 'facture', 'rang');
        $resultat = [];
        foreach ($staffing as $ligne) {
            $rang = self::entier($ligne['rang']);
            $resultat[$rang] = new MoisChiffres(
                $periodes[$rang],
                self::quantite($ligne['jours_facturables']),
                self::quantite($ligne['disponible']),
                self::quantite($ligne['conges']) ?? Quantite::zero(),
                self::quantite($ligne['affectes']),
                self::quantite($ligne['disponible_staffe']),
                self::entier($ligne['personnes']),
                array_map(static fn(array $l): ProjetValorise => new ProjetValorise(self::exiger($l['montant']), self::exiger($l['budget']), self::exiger($l['jours']), self::quantite($l['cout'])), $projets[$rang] ?? []),
                array_map(static fn(array $l): ProjetCarnet => new ProjetCarnet(self::exiger($l['montant']), self::exiger($l['consomme']), self::quantite($l['reste'])), $carnet[$rang] ?? []),
                self::quantite($facture[$rang] ?? null),
            );
        }
        ksort($resultat);

        return array_values($resultat);
    }

    public function fraicheurs(): array
    {
        /** @var array<string, string> $dates */
        $dates = $this->connexion->fetchAllKeyValue(
            "SELECT type_objet, MAX(applique_le)::text FROM import WHERE statut = 'applique' AND applique_le IS NOT NULL AND type_objet IN ('temps', 'affectations', 'absences', 'echeances') GROUP BY type_objet",
        );

        return array_combine(self::SOURCES, array_map(static fn(string $source): ?\DateTimeImmutable => isset($dates[$source]) ? new \DateTimeImmutable($dates[$source]) : null, self::SOURCES));
    }

    /**
     * @param list<Periode> $periodes
     *
     * @return array{string, array<string, int|string>}
     */
    private static function mois(array $periodes): array
    {
        $valeurs = [];
        $parametres = [];
        foreach ($periodes as $rang => $periode) {
            $valeurs[] = \sprintf('(%d, CAST(:d%d AS date), CAST(:f%d AS date), CAST(:o%d AS int))', $rang, $rang, $rang, $rang);
            $parametres += ['d' . $rang => $periode->debut->format('Y-m-d'), 'f' . $rang => $periode->fin->format('Y-m-d'), 'o' . $rang => $periode->joursOuvres];
        }

        return ['SELECT * FROM (VALUES ' . implode(', ', $valeurs) . ') AS m(rang, debut, fin, ouvres)', $parametres];
    }

    /**
     * @param array<string, int|string> $parametres
     *
     * @return list<array<string, mixed>>
     */
    private function lignes(string $requete, string $mois, array $parametres): array
    {
        return $this->connexion->fetchAllAssociative(\sprintf($requete, $mois), $parametres);
    }

    /**
     * @param array<string, int|string> $parametres
     *
     * @return array<int, list<array<string, mixed>>>
     */
    private function parRang(string $requete, string $mois, array $parametres): array
    {
        $parRang = [];
        foreach ($this->lignes($requete, $mois, $parametres) as $ligne) {
            $parRang[self::entier($ligne['rang'])][] = $ligne;
        }

        return $parRang;
    }

    private static function quantite(mixed $valeur): ?Quantite
    {
        return null === $valeur ? null : Quantite::depuis(\is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Nombre attendu.'));
    }

    private static function exiger(mixed $valeur): Quantite
    {
        return self::quantite($valeur) ?? throw new \UnexpectedValueException('Nombre attendu.');
    }

    private static function entier(mixed $valeur): int
    {
        return \is_int($valeur) ? $valeur : throw new \UnexpectedValueException('Entier attendu.');
    }
}
