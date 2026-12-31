<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Domain;

final class BesoinInconnu extends \DomainException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('Besoin %s inconnu.', $id));
    }
}
