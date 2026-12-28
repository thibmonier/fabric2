<?php

declare(strict_types=1);

// Story: US-002

namespace App\Shared\Domain;

/** Port : l'heure vient toujours d'ici, jamais d'un `new \DateTimeImmutable()` dans le métier (tests déterministes). */
interface Horloge
{
    public function maintenant(): \DateTimeImmutable;
}
