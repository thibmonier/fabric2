<?php

declare(strict_types=1);

// Story: US-002

namespace App\Shared\Domain;

/** Port : l'heure vient toujours d'ici, jamais d'un `new \DateTimeImmutable()` dans le métier (tests déterministes). */
interface Horloge
{
    public function maintenant(): \DateTimeImmutable;

    /** Jour civil de Paris (fuseau de l'entreprise) à minuit : ce que comparent échéances, périodes et retards. */
    public function aujourdhui(): \DateTimeImmutable;
}
