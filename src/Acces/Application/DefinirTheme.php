<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Application;

final readonly class DefinirTheme
{
    public function __construct(public string $utilisateurCode, public string $theme) {}
}
