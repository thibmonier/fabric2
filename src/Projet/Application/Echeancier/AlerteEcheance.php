<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Application\Echeancier;

use App\Projet\Domain\NiveauAlerte;

/** L'alerte la plus grave de l'échéancier, avec ce qu'il faut pour la dire : l'échéance, son retard et le seuil franchi. */
final readonly class AlerteEcheance
{
    public function __construct(
        public NiveauAlerte $niveau,
        public string $echeanceId,
        public string $libelleEcheance,
        public \DateTimeImmutable $datePrevue,
        public ?string $montant,
        public int $retardJours,
        public int $seuilJours,
    ) {}

    public function message(): string
    {
        return \sprintf(
            'Échéance non facturée : %d jours pour un seuil %s de %d jours.',
            $this->retardJours,
            NiveauAlerte::Rouge === $this->niveau ? 'critique' : 'à surveiller',
            $this->seuilJours,
        );
    }

    public function sansMontant(): self
    {
        return new self($this->niveau, $this->echeanceId, $this->libelleEcheance, $this->datePrevue, null, $this->retardJours, $this->seuilJours);
    }
}
