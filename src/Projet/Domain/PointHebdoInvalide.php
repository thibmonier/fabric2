<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Domain;

/** Point refusé : `champ` désigne le champ fautif (« synthese ») pour que l'écran et l'API l'affichent dessus. */
final class PointHebdoInvalide extends \DomainException
{
    public function __construct(public readonly string $champ, string $message)
    {
        parent::__construct($message);
    }

    public static function syntheseTropLongue(int $max): self
    {
        return new self('synthese', \sprintf('La synthèse ne dépasse pas %d caractères.', $max));
    }

    public static function texteTropLong(string $champ, int $max): self
    {
        return new self($champ, \sprintf('Le texte ne dépasse pas %d caractères.', $max));
    }
}
