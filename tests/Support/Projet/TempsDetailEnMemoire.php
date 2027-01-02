<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\LigneTemps;
use App\Projet\Domain\TempsDetailLecture;
use App\Projet\Domain\TempsLus;

/** Le port de lecture du détail des temps en mémoire, filtré sur la période comme la base ; garde les périodes demandées. */
final class TempsDetailEnMemoire implements TempsDetailLecture
{
    /** @var list<LigneTemps> */
    public array $temps = [];
    /** @var list<AffectationSemaine> */
    public array $affectations = [];
    /** @var list<array{\DateTimeImmutable, \DateTimeImmutable}> */
    public array $appels = [];

    public function lire(string $projetId, \DateTimeImmutable $du, \DateTimeImmutable $au): TempsLus
    {
        $this->appels[] = [$du, $au];

        return new TempsLus(
            array_values(array_filter($this->temps, static fn(LigneTemps $t): bool => $t->semaine >= $du && $t->semaine <= $au)),
            array_values(array_filter($this->affectations, static fn(AffectationSemaine $a): bool => $a->projetId === $projetId && $a->semaine >= $du && $a->semaine <= $au)),
        );
    }
}
