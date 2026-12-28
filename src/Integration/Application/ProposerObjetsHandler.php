<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\ObjetInterne;
use App\Integration\Domain\ReferentielInterne;
use App\Integration\Domain\TypeObjet;

/** Les cibles possibles d'une correspondance, par type (liste déroulante de l'écran). */
final readonly class ProposerObjetsHandler
{
    public const int LIMITE = 500;

    public function __construct(private ReferentielInterne $referentiel) {}

    /** @return array<string, list<ObjetInterne>> type (valeur de TypeObjet) => objets */
    public function __invoke(): array
    {
        $objets = [];
        foreach (TypeObjet::cases() as $type) {
            if ($type->estReference()) {
                $objets[$type->value] = $this->referentiel->proposer($type, self::LIMITE);
            }
        }

        return $objets;
    }
}
