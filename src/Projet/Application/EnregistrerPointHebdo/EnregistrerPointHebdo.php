<?php

declare(strict_types=1);

// Story: US-011, US-012, US-013

namespace App\Projet\Application\EnregistrerPointHebdo;

final readonly class EnregistrerPointHebdo
{
    /** @param list<CotationSaisie> $cotations les quatre axes, tels que saisis (texte : validés par le Domain, pour l'écran comme pour l'API)
     *
     * `dateJalon` (Y-m-d) décale le prochain jalon ; sans elle, il reste où il est. */
    public function __construct(
        public string $projetId,
        public ?string $synthese,
        public string $auteur,
        public string $statutGlobal,
        public ?string $justification,
        public array $cotations,
        public ?int $confianceJalon = null,
        public ?string $dateJalon = null,
    ) {}
}
