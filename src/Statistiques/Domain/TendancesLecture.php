<?php

declare(strict_types=1);

// Story: US-035

namespace App\Statistiques\Domain;

interface TendancesLecture
{
    /**
     * Atterrissage (consommé + reste à faire) de chaque projet à chacun de ces jours : le dernier fait enregistré dans les 7 jours qui
     * précèdent (jour inclus). Un jour sans fait, ou dont le reste à faire n'est pas saisi, est absent du résultat : rien n'est interpolé.
     *
     * @param list<string>              $projetIds
     * @param list<\DateTimeImmutable>  $jours
     *
     * @return array<string, array<string, Quantite>> projet => (jour « Y-m-d » => atterrissage)
     */
    public function atterrissages(array $projetIds, array $jours): array;
}
