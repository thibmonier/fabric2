<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Domain;

final class ArbitrageInconnu extends \DomainException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('Arbitrage %s inconnu.', $id));
    }
}
