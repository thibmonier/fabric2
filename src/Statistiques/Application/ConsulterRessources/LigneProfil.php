<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

use App\Statistiques\Domain\Quantite;

/** Un profil sur les quatre premières semaines : effectif, jours libres, besoin non couvert et leur écart (positif : jours libres en trop, négatif : il manque du monde). */
final readonly class LigneProfil
{
    public function __construct(public string $profil, public int $effectif, public Quantite $joursLibres, public Quantite $besoin) {}

    public function ecart(): Quantite
    {
        return $this->joursLibres->moins($this->besoin);
    }
}
