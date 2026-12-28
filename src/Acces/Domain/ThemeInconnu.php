<?php

declare(strict_types=1);

// Story: US-021

namespace App\Acces\Domain;

final class ThemeInconnu extends \DomainException
{
    public static function pour(string $valeur): self
    {
        return new self(\sprintf('Thème inconnu « %s » : « clair » ou « sombre » attendu.', mb_substr($valeur, 0, 40)));
    }
}
