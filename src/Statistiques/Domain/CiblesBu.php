<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Cibles en vigueur lues en base (table `seuil`) : TACE minimum en %, CA produit en euros ; nulles quand aucune ligne n'existe. */
final readonly class CiblesBu
{
    public function __construct(public ?Quantite $taceMin, public ?Quantite $caProduitMin, public ?Quantite $caProduitMax) {}
}
