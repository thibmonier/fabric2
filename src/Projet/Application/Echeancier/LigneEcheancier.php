<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Application\Echeancier;

use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\StatutEcheance;

/** Une ligne de l'échéancier : `montant` est nul quand les montants sont masqués (US-008). */
final readonly class LigneEcheancier
{
    public function __construct(
        public string $id,
        public string $libelle,
        public \DateTimeImmutable $datePrevue,
        public ?string $montant,
        public StatutEcheance $statut,
        public ?\DateTimeImmutable $dateFacturation,
        public int $retardJours,
        public ?NiveauAlerte $niveau,
    ) {}

    public function retardLibelle(): string
    {
        return match (true) {
            $this->retardJours > 0 => \sprintf('%d jour%s de retard', $this->retardJours, $this->retardJours > 1 ? 's' : ''),
            $this->statut->estFacture() => 'Sans objet',
            default => 'Pas encore due',
        };
    }

    public function sansMontant(): self
    {
        return new self($this->id, $this->libelle, $this->datePrevue, null, $this->statut, $this->dateFacturation, $this->retardJours, $this->niveau);
    }
}
