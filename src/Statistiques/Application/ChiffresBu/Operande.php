<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Application\ChiffresBu;

use App\Statistiques\Domain\Quantite;

/** Un terme du calcul d'un chiffre (détail) : unité « j » (jours), « eur » (euros) ou « n » (nombre) ; valeur nulle quand la donnée est absente. */
final readonly class Operande
{
    public function __construct(public string $libelle, public ?Quantite $valeur, public string $unite) {}
}
