<?php

declare(strict_types=1);

// Story: US-008

namespace App\Shared\Application;

/** Port : un coût portant sur ce nombre de personnes doit-il être masqué pour la personne connectée ? Renvoie la raison, ou null si la valeur est visible. */
interface MasquageCouts
{
    public function raison(int $personnes): ?string;
}
