<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Domain;

/** Une demande tranchée ou retirée ne change plus : on ne répond pas deux fois, on ne retire pas une décision rendue. */
final class ArbitrageDejaTranche extends \DomainException
{
    public static function pourId(string $id): self
    {
        return new self(\sprintf('L\'arbitrage %s n\'est plus ouvert : il ne peut plus être tranché ni retiré.', $id));
    }
}
