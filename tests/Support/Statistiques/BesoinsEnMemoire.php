<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Domain\BesoinsLecture;
use App\Statistiques\Domain\LigneCouverture;
use App\Statistiques\Domain\Quantite;

final class BesoinsEnMemoire implements BesoinsLecture
{
    /** @var list<LigneCouverture> */
    private array $lignes = [];

    public function ligne(string $projet, string $profil, string $lundi, string $besoin, string $ferme = '0', string $provisoire = '0', ?string $besoinId = null): self
    {
        $this->lignes[] = new LigneCouverture($besoinId ?? 'b-' . $projet . $profil, $projet, $profil, new \DateTimeImmutable($lundi), Quantite::depuis($besoin), Quantite::depuis($ferme), Quantite::depuis($provisoire), 'Projet ' . $projet);

        return $this;
    }

    public function couvertures(\DateTimeImmutable $debut, \DateTimeImmutable $fin, ?string $profil = null, ?string $projetId = null, ?FiltreAffectations $affectations = null): array
    {
        return array_values(array_filter($this->lignes, static fn(LigneCouverture $l): bool => $l->semaine >= $debut && $l->semaine <= $fin && (null === $profil || $l->profil === $profil) && (null === $projetId || $l->projetId === $projetId)));
    }
}
