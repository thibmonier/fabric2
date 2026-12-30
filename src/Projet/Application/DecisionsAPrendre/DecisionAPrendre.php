<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\DecisionsAPrendre;

use App\Projet\Domain\StatutCalcule;

/**
 * Une décision : un projet critique, ou une demande d'arbitrage ouverte. Aucun montant : la dérive est un pourcentage, la marge n'y figure pas (US-008).
 * L'échéance n'existe que pour un arbitrage ; pour un projet analysé elle porte la date de l'analyse du chef de projet.
 */
final readonly class DecisionAPrendre
{
    /** @param list<string> $options */
    public function __construct(
        public string $projetId,
        public string $projetNom,
        public string $client,
        public ?StatutCalcule $sante,
        public ?string $derivePourcentage,
        public NatureDecision $nature,
        public bool $critique,
        public ?string $cause,
        public array $options,
        public ?\DateTimeImmutable $echeance,
        public bool $enRetard,
        public ?string $arbitrageId,
        public ?\DateTimeImmutable $analyseLe = null,
    ) {}
}
