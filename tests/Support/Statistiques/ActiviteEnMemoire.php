<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\ActiviteLecture;
use App\Statistiques\Domain\ActivitePersonneSemaine;
use App\Statistiques\Domain\Quantite;

/** Les personnes facturables sont déclarées par semaine (lundi) : `personne('2027-01-04', ferme: '5')`. La plage demandée est mémorisée. */
final class ActiviteEnMemoire implements ActiviteLecture
{
    /** @var list<ActivitePersonneSemaine> */
    private array $lignes = [];
    /** @var list<?string> profil de chaque ligne, dans le même ordre */
    private array $profils = [];
    /** @var list<array{string, string}> */
    public array $plages = [];

    public function personne(string $lundi, string $ferme = '0', string $provisoire = '0', string $conges = '0', string $capacite = '5', ?string $profil = null): self
    {
        $this->profils[] = $profil;
        $this->lignes[] = new ActivitePersonneSemaine(new \DateTimeImmutable($lundi), Quantite::depuis($capacite), Quantite::depuis($ferme), Quantite::depuis($provisoire), Quantite::depuis($conges));

        return $this;
    }

    public function personnes(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null): array
    {
        $this->plages[] = [$debut->format('Y-m-d'), $fin->format('Y-m-d')];

        return array_values(array_filter($this->lignes, fn(ActivitePersonneSemaine $l, int $rang): bool => $l->semaine >= $debut && $l->semaine <= $fin && (null === $profil || $this->profils[$rang] === $profil), \ARRAY_FILTER_USE_BOTH));
    }
}
