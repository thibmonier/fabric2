<?php

declare(strict_types=1);

// Story: US-047

namespace App\Shared\Application;

final readonly class FicheCollaborateur
{
    public function __construct(public string $nom, public ?string $profil) {}
}
