<?php

declare(strict_types=1);

// Story: US-038

namespace App\Integration\Application;

use App\Integration\Domain\IdentifiantInconnu;
use App\Integration\Domain\IdentifiantsInconnus;

/** Les clés à rattacher : liste de l'écran Correspondances et compteur de l'accueil de l'administration. */
final readonly class ListerIdentifiantsInconnusHandler
{
    public const int LIMITE = 200;

    public function __construct(private IdentifiantsInconnus $identifiants) {}

    /** @return list<IdentifiantInconnu> */
    public function __invoke(): array
    {
        return $this->identifiants->ouverts(self::LIMITE);
    }
}
