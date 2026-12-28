<?php

declare(strict_types=1);

// Story: US-005

namespace App\Integration\Domain;

/** Erreur de base de données pendant l'écriture d'un lot : l'import est rejeté, rien n'est gardé. */
final class EcritureEchouee extends \RuntimeException
{
    public static function depuis(\Throwable $cause): self
    {
        return new self('Erreur de base de données pendant l\'écriture du lot : rien n\'a été appliqué.', previous: $cause);
    }
}
