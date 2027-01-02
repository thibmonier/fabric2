<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Domain\Ia;

/** La note ou le risque d'où vient un élément : le lien que l'écran affiche pour le vérifier. */
final readonly class SourcePreparation
{
    public function __construct(public TypeSourcePreparation $type, public string $id) {}
}
