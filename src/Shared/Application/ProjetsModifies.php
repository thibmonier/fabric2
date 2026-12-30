<?php

declare(strict_types=1);

// Story: US-016

namespace App\Shared\Application;

/** Port : des données d'un ou de tous les projets ont changé, leurs alertes sont à recalculer (de façon asynchrone, un message par projet). */
interface ProjetsModifies
{
    public function projet(string $projetId): void;

    public function tous(): void;
}
