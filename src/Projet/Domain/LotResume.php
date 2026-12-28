<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Domain;

final readonly class LotResume
{
    public function __construct(public string $id, public string $libelle) {}
}
