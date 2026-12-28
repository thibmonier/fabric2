<?php

declare(strict_types=1);

// Story: US-001

namespace App\Acces\Domain;

final class ProfilInconnu extends \DomainException
{
    public static function pourCode(string $code): self
    {
        return new self(\sprintf('Aucun profil ne correspond au code « %s ».', $code));
    }
}
