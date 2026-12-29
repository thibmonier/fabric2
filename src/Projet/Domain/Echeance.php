<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Domain;

/** Échéance de facturation d'un projet ; `montant` est un décimal en texte (« 14400.00 »), jamais un flottant. */
final readonly class Echeance
{
    public function __construct(
        public string $id,
        public string $projetId,
        public string $libelle,
        public \DateTimeImmutable $datePrevue,
        public string $montant,
        public StatutEcheance $statut,
        public ?\DateTimeImmutable $dateFacturation,
    ) {}
}
