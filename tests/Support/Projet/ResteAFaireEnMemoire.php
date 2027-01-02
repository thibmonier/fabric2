<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\LotRepository;
use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireRepository;

/** Les deux ports de la saisie du reste à faire, en mémoire : lots connus et historique en ajout seul. */
final class ResteAFaireEnMemoire implements ResteAFaireRepository, LotRepository
{
    /** @var array<string, string> projet par lot */
    private array $lots = [];
    /** @var list<ResteAFaire> */
    public array $saisies = [];

    public function avecLot(string $lotId, string $projetId): self
    {
        $this->lots[$lotId] = $projetId;

        return $this;
    }

    public function projetIdDuLot(string $lotId): ?string
    {
        return $this->lots[$lotId] ?? null;
    }

    public function identifiantSuivant(): string
    {
        return \sprintf('0194f1c2-0003-7000-8000-%012d', \count($this->saisies) + 1);
    }

    public function ajouter(ResteAFaire $saisie): void
    {
        $this->saisies[] = $saisie;
    }

    public function historique(string $lotId): array
    {
        $saisies = array_values(array_filter($this->saisies, static fn(ResteAFaire $s): bool => $s->lotId === $lotId));

        return array_reverse($saisies);
    }

    public function dernieresDuProjet(string $projetId): array
    {
        $derniers = [];
        foreach ($this->saisies as $saisie) {
            if (($this->lots[$saisie->lotId] ?? null) !== $projetId) {
                continue;
            }
            $cle = $saisie->lotId . '|' . ($saisie->profilCode ?? '');
            if (!isset($derniers[$cle]) || [$saisie->saisiLe, $saisie->id] > [$derniers[$cle]->saisiLe, $derniers[$cle]->id]) {
                $derniers[$cle] = $saisie;
            }
        }

        return array_values($derniers);
    }

    public function derniereSaisieDuProjet(string $projetId): ?\DateTimeImmutable
    {
        $dates = [];
        foreach ($this->saisies as $saisie) {
            ($this->lots[$saisie->lotId] ?? null) === $projetId && $dates[] = $saisie->saisiLe;
        }

        return [] === $dates ? null : max($dates);
    }
}
