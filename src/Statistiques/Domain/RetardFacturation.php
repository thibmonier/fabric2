<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Échéances non facturées dont la date prévue est passée (US-039) : leur nombre, leur total (nul sans retard) et la plus ancienne. */
final readonly class RetardFacturation
{
    public function __construct(public int $echeances, public ?Quantite $montant, public ?string $projet, public ?string $libelle, public int $jours, public ?string $projetId = null) {}
}
