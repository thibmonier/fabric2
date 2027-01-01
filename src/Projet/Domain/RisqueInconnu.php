<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Domain;

final class RisqueInconnu extends \DomainException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('Risque %s inconnu.', $id));
    }
}
