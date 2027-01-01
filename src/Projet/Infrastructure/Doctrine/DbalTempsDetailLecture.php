<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\LigneTemps;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\TempsDetailLecture;
use App\Projet\Domain\TempsLus;
use App\Shared\Application\FicheCollaborateur;
use App\Shared\Application\FichesCollaborateurs;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

/**
 * Deux requêtes groupées, sans sous-requête corrélée (temps, puis affectations fermes), et une lecture des fiches par le port du module Integration,
 * propriétaire de la table collaborateur. Le groupement par semaine s'appuie sur l'index temps_projet_jour_idx (projet_id, jour) : aucun index de plus.
 */
#[AsAlias(TempsDetailLecture::class)]
final readonly class DbalTempsDetailLecture implements TempsDetailLecture
{
    public function __construct(private Connection $connexion, private FichesCollaborateurs $fiches) {}

    public function lire(string $projetId, \DateTimeImmutable $du, \DateTimeImmutable $au): TempsLus
    {
        if (!Uuid::isValid($projetId)) {
            return new TempsLus([], []);
        }
        $parametres = ['projet' => $projetId, 'du' => $du->format('Y-m-d'), 'au' => $au->format('Y-m-d')];
        $temps = $this->connexion->fetchAllAssociative(
            "SELECT t.collaborateur_id, l.libelle AS lot, date_trunc('week', t.jour)::date AS semaine, SUM(t.jours)::text AS jours
             FROM temps t LEFT JOIN lot l ON l.id = t.lot_id
             WHERE t.projet_id = :projet AND t.jour BETWEEN :du AND :au
             GROUP BY t.collaborateur_id, l.id, l.libelle, date_trunc('week', t.jour)",
            $parametres,
        );
        $affectations = $this->connexion->fetchAllAssociative(
            "SELECT a.collaborateur_id, a.semaine, SUM(a.jours)::text AS jours
             FROM affectation a
             WHERE a.projet_id = :projet AND a.nature = 'ferme' AND a.semaine BETWEEN :du AND :au
             GROUP BY a.collaborateur_id, a.semaine",
            $parametres,
        );
        $fiches = $this->fiches->parIdentifiants(array_values(array_unique(array_map(static fn(array $l): string => self::texte($l['collaborateur_id']), [...$temps, ...$affectations]))));

        return new TempsLus(
            array_map(fn(array $l): LigneTemps => $this->temps($l, $fiches), $temps),
            array_map(fn(array $l): AffectationSemaine => $this->affectation($projetId, $l, $fiches), $affectations),
        );
    }

    /**
     * @param array<string, mixed>              $l
     * @param array<string, FicheCollaborateur> $fiches
     */
    private function temps(array $l, array $fiches): LigneTemps
    {
        $id = self::texte($l['collaborateur_id']);
        $fiche = $fiches[$id] ?? new FicheCollaborateur('', null);

        return new LigneTemps($id, $fiche->nom, $fiche->profil, \is_string($l['lot']) ? $l['lot'] : null, new \DateTimeImmutable(self::texte($l['semaine'])), self::centiemes($l['jours']));
    }

    /**
     * @param array<string, mixed>              $l
     * @param array<string, FicheCollaborateur> $fiches
     */
    private function affectation(string $projetId, array $l, array $fiches): AffectationSemaine
    {
        $id = self::texte($l['collaborateur_id']);
        $fiche = $fiches[$id] ?? new FicheCollaborateur('', null);

        return new AffectationSemaine($projetId, $id, $fiche->nom, $fiche->profil, new \DateTimeImmutable(self::texte($l['semaine'])), self::texte($l['jours']), NatureAffectation::Ferme);
    }

    private static function centiemes(mixed $valeur): int
    {
        return \App\Projet\Domain\Centiemes::depuis(self::texte($valeur));
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
