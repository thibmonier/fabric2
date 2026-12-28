<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Ecriture;

final class ReferenceIntrouvable extends \RuntimeException
{
    public static function pour(string $champ, string $cle): self
    {
        return new self(\sprintf('Colonne « %s » : aucune ligne importée avec la clé « %s » pour cette source.', $champ, $cle));
    }
}
