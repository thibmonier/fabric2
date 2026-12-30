<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Domain;

final class AlerteInconnue extends \RuntimeException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('L\'alerte « %s » n\'existe pas.', $id));
    }
}
