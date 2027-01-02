<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\IdentifiantsProjets;
use App\Projet\Domain\ResultatControle;

/** Contrôles des alertes et liste des projets en mémoire. */
final class ControlesEnMemoire implements ControlesAlertesRepository, IdentifiantsProjets
{
    /** @var list<ControleAlertes> */
    public array $controles = [];

    /** @param list<string> $projets */
    public function __construct(public array $projets = []) {}

    public function identifiantSuivant(): string
    {
        return \sprintf('0194f1c2-0c00-7000-8000-%012d', \count($this->controles) + 1);
    }

    public function enregistrer(ControleAlertes $controle): void
    {
        $this->controles[] = $controle;
    }

    public function dernier(): ?ControleAlertes
    {
        $controles = $this->controles;
        usort($controles, static fn(ControleAlertes $a, ControleAlertes $b): int => $b->termineLe <=> $a->termineLe);

        return $controles[0] ?? null;
    }

    public function dernierReussi(): ?ControleAlertes
    {
        $reussis = array_filter($this->controles, static fn(ControleAlertes $c): bool => ResultatControle::Reussi === $c->resultat);
        usort($reussis, static fn(ControleAlertes $a, ControleAlertes $b): int => $b->termineLe <=> $a->termineLe);

        return $reussis[0] ?? null;
    }

    public function tous(): array
    {
        return $this->projets;
    }
}
