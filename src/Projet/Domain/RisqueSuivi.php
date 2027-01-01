<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Domain;

/** Un risque vu un jour donné : les jours de retard de son action, `null` tant qu'elle n'est pas échue (jamais zéro). */
final readonly class RisqueSuivi
{
    public function __construct(public Risque $risque, public ?int $joursDeRetard) {}

    public static function de(Risque $risque, \DateTimeImmutable $jour): self
    {
        if (!$risque->actionEchue($jour)) {
            return new self($risque, null);
        }
        $echeance = new \DateTimeImmutable($risque->echeance->format('Y-m-d'));

        return new self($risque, (int) $echeance->diff(new \DateTimeImmutable($jour->format('Y-m-d')))->days);
    }

    public function estEchu(): bool
    {
        return null !== $this->joursDeRetard;
    }
}
