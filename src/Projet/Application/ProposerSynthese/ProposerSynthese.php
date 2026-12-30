<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Application\ProposerSynthese;

use App\Projet\Application\EnregistrerPointHebdo\CotationSaisie;

/** Le point en cours de saisie, tel que l'écran ou l'API le envoie : il n'existe pas encore en base. */
final readonly class ProposerSynthese
{
    /** @param list<CotationSaisie> $cotations */
    public function __construct(
        public string $profil,
        public string $statutGlobal,
        public ?string $justification,
        public array $cotations,
        public ?string $notes,
    ) {}
}
