<?php

declare(strict_types=1);

// Story: US-005

namespace App\Integration\Domain;

final class ImportEnCours extends \DomainException
{
    public static function pourSource(string $code): self
    {
        return new self(\sprintf('Un import est déjà en cours pour la source « %s » : attendez la fin de son traitement.', $code));
    }
}
