<?php

declare(strict_types=1);

// Story: US-008

namespace App\Statistiques\Domain;

interface CoutsConsommes
{
    /** Coût des temps du projet jusqu'au jour inclus, au tarif du profil en vigueur le jour travaillé. */
    public function coutConsomme(string $projetId, \DateTimeImmutable $jour): CoutConsomme;
}
