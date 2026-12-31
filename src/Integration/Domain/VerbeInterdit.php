<?php

declare(strict_types=1);

// Story: US-024

namespace App\Integration\Domain;

/** Une requête autre que GET a été tentée vers Float : le connecteur est en lecture seule (CA-4). */
final class VerbeInterdit extends \LogicException
{
    public static function pour(string $verbe): self
    {
        return new self(\sprintf('Le connecteur Float est en lecture seule : le verbe %s est interdit.', $verbe));
    }
}
