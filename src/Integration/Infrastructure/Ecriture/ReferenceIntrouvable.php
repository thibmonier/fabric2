<?php

declare(strict_types=1);

// Story: US-002, US-004

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\ReferenceInconnue;
use App\Integration\Domain\TypeObjet;

final class ReferenceIntrouvable extends \RuntimeException
{
    public function __construct(public readonly ReferenceInconnue $reference, string $message)
    {
        parent::__construct($message);
    }

    public static function pour(string $champ, TypeObjet $type, string $cle): self
    {
        return new self(
            new ReferenceInconnue($type, $cle),
            \sprintf('Colonne « %s » : aucune ligne importée avec la clé « %s » pour cette source, ni correspondance enregistrée.', $champ, $cle),
        );
    }
}
