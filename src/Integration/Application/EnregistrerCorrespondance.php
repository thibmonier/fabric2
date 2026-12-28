<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

/** Relie la clé d'un objet de la source (`type` = valeur de TypeObjet) à un identifiant interne. */
final readonly class EnregistrerCorrespondance
{
    public function __construct(
        public string $source,
        public string $type,
        public string $cleSource,
        public string $idInterne,
        public string $auteur,
    ) {}
}
