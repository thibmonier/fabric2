<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Domain;

/** Float est injoignable ou a répondu autrement qu'attendu (le message ne contient jamais le jeton). */
final class FloatIndisponible extends \RuntimeException
{
    public static function statut(int $code): self
    {
        return new self(\sprintf('Float a répondu avec le statut %d.', $code));
    }

    public static function injoignable(): self
    {
        return new self('Float est injoignable.');
    }

    public static function reponseIllisible(): self
    {
        return new self('La réponse de Float est illisible ou incomplète.');
    }
}
