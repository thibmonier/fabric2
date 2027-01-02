<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

final class SourceInconnue extends \DomainException
{
    public static function pourCode(string $code): self
    {
        return new self(\sprintf('Aucune source ne correspond au code « %s ».', SaisieBornee::de($code)));
    }
}
