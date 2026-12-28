<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Application;

final readonly class OuvrirSession
{
    public function __construct(public string $profil) {}
}
