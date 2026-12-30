<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\Alertes;

/**
 * @param list<AlerteExpliquee> $ouvertes alertes ouvertes correspondant au filtre
 * @param int                   $totalOuvertes alertes ouvertes du périmètre, filtre ignoré
 * @param list<AlerteExpliquee> $closes les plus récemment closes (le filtre ne s'y applique pas)
 */
final readonly class ListeAlertes
{
    public function __construct(public array $ouvertes, public int $totalOuvertes, public array $closes) {}
}
