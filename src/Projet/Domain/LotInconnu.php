<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Domain;

final class LotInconnu extends \DomainException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('Le lot « %s » n\'existe pas.', $id));
    }
}
