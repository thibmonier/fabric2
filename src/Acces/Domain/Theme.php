<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Domain;

enum Theme: string
{
    case Clair = 'clair';
    case Sombre = 'sombre';

    public static function parDefaut(): self
    {
        return self::Clair;
    }

    /** @throws ThemeInconnu */
    public static function depuis(string $valeur): self
    {
        return self::tryFrom($valeur) ?? throw ThemeInconnu::pour($valeur);
    }
}
