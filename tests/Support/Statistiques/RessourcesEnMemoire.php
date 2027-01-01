<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Domain\OccupationPersonneSemaine;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RessourcesLecture;

/** Les personnes sont déclarées par semaine (lundi) : `personne('Julie', 'dev_back', '2027-01-04', ferme: '5')`. */
final class RessourcesEnMemoire implements RessourcesLecture
{
    /** @var list<OccupationPersonneSemaine> */
    private array $lignes = [];
    /** @var list<array{string, string, ?string}> */
    public array $appels = [];

    public function personne(string $nom, ?string $profil, string $lundi, string $ferme = '0', string $provisoire = '0', string $conges = '0', string $capacite = '5'): self
    {
        $this->lignes[] = new OccupationPersonneSemaine('id-' . $nom, $nom, $profil, new \DateTimeImmutable($lundi), Quantite::depuis($capacite), Quantite::depuis($ferme), Quantite::depuis($provisoire), Quantite::depuis($conges));

        return $this;
    }

    public function personnes(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null, ?FiltreAffectations $affectations = null): array
    {
        $this->appels[] = [$debut->format('Y-m-d'), $fin->format('Y-m-d'), $profil];

        return array_values(array_filter($this->lignes, static fn(OccupationPersonneSemaine $l): bool => $l->semaine >= $debut && $l->semaine <= $fin && (null === $profil || $l->profil === $profil)));
    }

    public function affectationsConnues(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?FiltreAffectations $affectations = null): bool
    {
        return array_any($this->lignes, static fn(OccupationPersonneSemaine $l): bool => $l->semaine >= $debut && $l->semaine <= $fin && !$l->affecte()->estNul());
    }

    public function clients(): array
    {
        return [];
    }

    public function profils(): array
    {
        $profils = array_unique(array_filter(array_map(static fn(OccupationPersonneSemaine $l): ?string => $l->profil, $this->lignes)));
        sort($profils);

        return $profils;
    }
}
