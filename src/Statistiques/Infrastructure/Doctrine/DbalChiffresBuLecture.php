<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\ChiffresBuLecture;
use App\Statistiques\Domain\ComplementsMois;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Periode;
use App\Statistiques\Domain\ProjetCarnet;
use App\Statistiques\Domain\ProjetValorise;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Infrastructure\Doctrine\Requetes\MoisSql;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteCarnet;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteFacturation;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequetePrevu;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteProjets;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteSansMission;
use App\Statistiques\Infrastructure\Doctrine\Requetes\RequeteStaffing;
use App\Statistiques\Infrastructure\Doctrine\Requetes\Valeurs;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Agrégats des mois demandés en quatre requêtes (staffing et temps, projets valorisés, carnet, facturation ; une classe chacune dans Requetes/) plus la fraîcheur,
 * chacune jointe aux mois une seule fois : pas de sous-requête corrélée dans le SELECT (JIT de PostgreSQL, rétro du sprint 5).
 *
 * shortcut: pas de table de faits mensuels ; tout se lit dans les tables sources à chaque appel (mesuré sous 200 ms par ChiffresBuLectureTest).
 * À reprendre dans fait_quotidien_personne si la lecture dépasse ce budget. Congés comptés par semaine dont le lundi tombe dans la période.
 */
#[AsAlias(ChiffresBuLecture::class)]
final readonly class DbalChiffresBuLecture implements ChiffresBuLecture
{
    private const array SOURCES = ['temps', 'affectations', 'absences', 'echeances'];

    private RequeteStaffing $staffing;
    private RequeteProjets $projets;
    private RequeteCarnet $carnet;
    private RequeteFacturation $facturation;
    private RequetePrevu $prevu;
    private RequeteSansMission $sansMission;

    public function __construct(private Connection $connexion)
    {
        $this->staffing = new RequeteStaffing($connexion);
        $this->projets = new RequeteProjets($connexion);
        $this->carnet = new RequeteCarnet($connexion);
        $this->facturation = new RequeteFacturation($connexion);
        $this->prevu = new RequetePrevu($connexion);
        $this->sansMission = new RequeteSansMission(new DbalActiviteLecture($connexion));
    }

    public function chiffres(array $periodes): array
    {
        if ([] === $periodes) {
            return [];
        }
        $mois = MoisSql::depuis($periodes);
        [$projets, $carnet, $facture] = [$this->projets->lire($mois), $this->carnet->lire($mois), $this->facturation->lire($mois)];
        [$prevu, $sansMission] = [$this->prevu->lire($mois), $this->sansMission->lire($periodes)];
        $resultat = [];
        foreach ($this->staffing->lire($mois) as $ligne) {
            $rang = Valeurs::entier($ligne['rang']);
            $resultat[$rang] = self::mois($periodes[$rang], $ligne, $projets[$rang] ?? [], $carnet[$rang] ?? [], $facture[$rang] ?? null)
                ->avecComplements(new ComplementsMois(Valeurs::quantite($prevu[$rang] ?? null), $sansMission[$rang] ?? null));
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
     * @param array<string, mixed>       $staffing
     * @param list<array<string, mixed>> $projets
     * @param list<array<string, mixed>> $carnet
     */
    private static function mois(Periode $periode, array $staffing, array $projets, array $carnet, mixed $facture): MoisChiffres
    {
        return new MoisChiffres(
            $periode,
            Valeurs::quantite($staffing['jours_facturables']),
            Valeurs::quantite($staffing['disponible']),
            Valeurs::quantite($staffing['conges']) ?? Quantite::zero(),
            Valeurs::quantite($staffing['affectes']),
            Valeurs::quantite($staffing['disponible_staffe']),
            Valeurs::entier($staffing['personnes']),
            array_map(static fn(array $l): ProjetValorise => new ProjetValorise(Valeurs::exiger($l['montant']), Valeurs::exiger($l['budget']), Valeurs::exiger($l['jours']), Valeurs::quantite($l['cout'])), $projets),
            array_map(static fn(array $l): ProjetCarnet => new ProjetCarnet(Valeurs::exiger($l['montant']), Valeurs::exiger($l['consomme']), Valeurs::quantite($l['reste'])), $carnet),
            Valeurs::quantite($facture),
        );
    }
}
