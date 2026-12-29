<?php

declare(strict_types=1);

// Story: US-012

namespace App\Projet\Application\EnregistrerPointHebdo;

/** Une cotation telle que reçue de l'écran ou de l'API : du texte, validé par le Domain. */
final readonly class CotationSaisie
{
    public function __construct(public string $axe, public string $niveau, public string $tendance) {}
}
