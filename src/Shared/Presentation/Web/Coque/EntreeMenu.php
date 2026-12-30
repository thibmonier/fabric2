<?php

declare(strict_types=1);

namespace App\Shared\Presentation\Web\Coque;

// Une entrée de la barre latérale : l'icône est un nom (le tracé SVG est dans le gabarit), l'état actif est calculé par le menu.
final readonly class EntreeMenu
{
    public function __construct(
        public string $libelle,
        public string $route,
        public string $icone,
        public bool $active,
        /** @var array<string, string> */
        public array $parametres = [],
    ) {}
}
