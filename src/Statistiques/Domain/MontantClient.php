<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Le montant des contrats actifs d'un client : la matière du bloc « Poids des clients ». */
final readonly class MontantClient
{
    public function __construct(public string $nom, public Quantite $montant) {}
}
