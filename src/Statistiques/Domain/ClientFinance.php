<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Un client proposé par le filtre de l'écran Finance. */
final readonly class ClientFinance
{
    public function __construct(public string $id, public string $nom) {}
}
