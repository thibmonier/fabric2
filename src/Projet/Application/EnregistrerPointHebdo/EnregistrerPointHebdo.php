<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Application\EnregistrerPointHebdo;

final readonly class EnregistrerPointHebdo
{
    public function __construct(public string $projetId, public ?string $synthese, public string $auteur) {}
}
