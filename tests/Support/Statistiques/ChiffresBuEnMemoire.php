<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\ChiffresBuLecture;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\Periode;

/** Lecture des chiffres de la BU en mémoire : un mois non déclaré n'a aucune donnée (rien d'importé). */
final class ChiffresBuEnMemoire implements ChiffresBuLecture
{
    /** @var array<string, MoisChiffres> */
    private array $mois = [];
    /** @var array<string, ?\DateTimeImmutable> */
    public array $fraicheurs = [];
    /** @var list<list<string>> */
    public array $appels = [];

    public function declarer(string $cle, MoisChiffres $chiffres): self
    {
        $this->mois[$cle] = $chiffres;

        return $this;
    }

    public function chiffres(array $periodes): array
    {
        $this->appels[] = array_map(static fn(Periode $p): string => $p->cle(), $periodes);

        return array_map(fn(Periode $p): MoisChiffres => $this->mois[$p->cle()] ?? MoisChiffres::vide($p), $periodes);
    }

    public function fraicheurs(): array
    {
        return $this->fraicheurs;
    }
}
