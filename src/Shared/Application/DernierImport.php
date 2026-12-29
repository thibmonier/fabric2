<?php

declare(strict_types=1);

// Story: US-038

namespace App\Shared\Application;

/** Port : quand les données affichées ont été importées pour la dernière fois (mention de fraîcheur de l'en-tête). */
interface DernierImport
{
    /** @return \DateTimeImmutable|null l'heure du dernier import appliqué, `null` tant qu'aucun n'a abouti */
    public function termineLe(): ?\DateTimeImmutable;
}
