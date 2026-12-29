<?php

declare(strict_types=1);

// Story: US-022

namespace App\Acces\Application;

final readonly class DefinirThemeGraphiques
{
    public function __construct(public string $utilisateurCode, public string $theme) {}
}
