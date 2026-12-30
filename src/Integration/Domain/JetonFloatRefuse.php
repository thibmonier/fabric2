<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Domain;

/** Float a refusé le jeton (401). Le message ne contient jamais le jeton. */
final class JetonFloatRefuse extends \DomainException
{
    public static function refuse(): self
    {
        return new self('Float a refusé le jeton d\'accès (401) : vérifier la variable FLOAT_API_TOKEN.');
    }
}
