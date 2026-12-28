<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Domain;

final class ProjetInconnu extends \RuntimeException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('Le projet « %s » n\'existe pas.', $id));
    }
}
