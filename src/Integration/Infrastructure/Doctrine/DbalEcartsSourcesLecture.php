<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\CelluleSources;
use App\Integration\Domain\EcartsSourcesLecture;
use App\Shared\Domain\Horloge;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Une lecture par famille d'écart, sans sous-requête corrélée : le planifié ferme et le temps sont agrégés une fois par personne, projet et semaine (deux sous-requêtes indépendantes), puis joints.
 * Le temps se groupe par semaine ISO (lundi) comme `DbalTempsDetailLecture`, donc les jours non saisis du détail des temps sont ceux de l'écran des écarts.
 * shortcut: le tri et la tolérance sont appliqués deux fois (SQL pour borner le volume, domaine pour la règle) ; à revoir si une troisième famille d'écart arrive.
 */
#[AsAlias(EcartsSourcesLecture::class)]
final readonly class DbalEcartsSourcesLecture implements EcartsSourcesLecture
{
    /** Valeur de repli si la ligne de seuil a disparu (décision du PO : 0,5 jour). */
    private const int TOLERANCE_PAR_DEFAUT = 50;

    private const string AGREGATS = "WITH planifie AS (
            SELECT a.collaborateur_id, a.projet_id, a.semaine, SUM(a.jours) AS jours
            FROM affectation a WHERE a.nature = 'ferme' AND a.semaine BETWEEN :du AND :au GROUP BY a.collaborateur_id, a.projet_id, a.semaine
        ), saisi AS (
            SELECT t.collaborateur_id, t.projet_id, date_trunc('week', t.jour)::date AS semaine, SUM(t.jours) AS jours
            FROM temps t WHERE t.jour BETWEEN :du AND :fin GROUP BY t.collaborateur_id, t.projet_id, date_trunc('week', t.jour)
        )";

    public function __construct(private Connection $connexion, private Horloge $horloge) {}

    public function tolerance(): int
    {
        $valeur = $this->connexion->fetchOne(
            "SELECT valeur FROM seuil WHERE regle = 'ecart_sources' AND valide_depuis <= CAST(:maintenant AS timestamptz) ORDER BY valide_depuis DESC LIMIT 1",
            ['maintenant' => $this->horloge->maintenant()->format(\DATE_ATOM)],
        );

        return \is_string($valeur) ? (int) round((float) $valeur * 100) : self::TOLERANCE_PAR_DEFAUT;
    }

    public function planifiesSansTemps(\DateTimeImmutable $du, \DateTimeImmutable $au, int $tolerance): array
    {
        return $this->lire(self::AGREGATS . '
            SELECT p.collaborateur_id, c.nom_affiche AS personne, p.projet_id, pr.nom AS projet, p.semaine, p.jours::text AS planifie, COALESCE(s.jours, 0)::text AS saisi
            FROM planifie p
            LEFT JOIN saisi s ON s.collaborateur_id = p.collaborateur_id AND s.projet_id = p.projet_id AND s.semaine = p.semaine
            JOIN collaborateur c ON c.id = p.collaborateur_id JOIN projet pr ON pr.id = p.projet_id
            WHERE p.jours - COALESCE(s.jours, 0) > :tolerance', $du, $au, $tolerance);
    }

    public function tempsSansAffectation(\DateTimeImmutable $du, \DateTimeImmutable $au, int $tolerance): array
    {
        return $this->lire(self::AGREGATS . '
            SELECT s.collaborateur_id, c.nom_affiche AS personne, s.projet_id, pr.nom AS projet, s.semaine, COALESCE(p.jours, 0)::text AS planifie, s.jours::text AS saisi
            FROM saisi s
            LEFT JOIN planifie p ON p.collaborateur_id = s.collaborateur_id AND p.projet_id = s.projet_id AND p.semaine = s.semaine
            JOIN collaborateur c ON c.id = s.collaborateur_id JOIN projet pr ON pr.id = s.projet_id
            WHERE s.jours - COALESCE(p.jours, 0) > :tolerance AND s.semaine BETWEEN :du AND :au', $du, $au, $tolerance);
    }

    /** @return list<CelluleSources> */
    private function lire(string $sql, \DateTimeImmutable $du, \DateTimeImmutable $au, int $tolerance): array
    {
        $lignes = $this->connexion->fetchAllAssociative($sql, [
            'du' => $du->format('Y-m-d'),
            'au' => $au->format('Y-m-d'),
            'fin' => $au->modify('+6 days')->format('Y-m-d'),
            'tolerance' => number_format($tolerance / 100, 2, '.', ''),
        ]);

        return array_map(static fn(array $l): CelluleSources => new CelluleSources(
            self::texte($l['collaborateur_id']),
            self::texte($l['personne']),
            self::texte($l['projet_id']),
            self::texte($l['projet']),
            new \DateTimeImmutable(self::texte($l['semaine'])),
            self::centiemes($l['planifie']),
            self::centiemes($l['saisi']),
        ), $lignes);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }

    private static function centiemes(mixed $valeur): int
    {
        return (int) round((float) self::texte($valeur) * 100);
    }
}
