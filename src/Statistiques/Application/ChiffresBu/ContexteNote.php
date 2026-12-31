<?php

declare(strict_types=1);

// Story: US-049

namespace App\Statistiques\Application\ChiffresBu;

/** Ce que la présentation sait déjà dire autour d'un chiffre et que son indicateur compose en note : « à date », mois précédent, cible et écart, sous-ligne. */
final readonly class ContexteNote
{
    /** @param string $precedent « · novembre : 82,3 % » ou vide ; $cible « 85 % · écart de 4,9 points » ou vide ; $sousLigne la phrase de l'indicateur, quand il en a une */
    public function __construct(public bool $aDate, public string $precedent, public string $cible, public ?string $sousLigne = null) {}
}
