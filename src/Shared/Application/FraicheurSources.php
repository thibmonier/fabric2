<?php

declare(strict_types=1);

// Story: US-023

namespace App\Shared\Application;

/** Port : la fraîcheur de chaque source de données, pour les écrans de chiffres et GET /api/v1/sources/fraicheur (modèle : DernierImport). */
interface FraicheurSources
{
    /** @return list<FraicheurSource> toutes les sources, triées par code */
    public function parSource(): array;
}
