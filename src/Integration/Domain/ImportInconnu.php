<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

final class ImportInconnu extends \DomainException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('Aucun import ne porte l\'identifiant « %s ».', $id));
    }
}
