<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Application\Alertes;

/** Alertes ouvertes correspondant au filtre, total ouvert du périmètre (filtre ignoré) et alertes les plus récemment closes (le filtre ne s'y applique pas). */
final readonly class ListeAlertes
{
    /**
     * @param list<AlerteExpliquee> $ouvertes
     * @param list<AlerteExpliquee> $closes
     */
    public function __construct(public array $ouvertes, public int $totalOuvertes, public array $closes) {}
}
