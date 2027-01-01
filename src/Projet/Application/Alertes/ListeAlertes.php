<?php

declare(strict_types=1);

// Story: US-017, US-054

namespace App\Projet\Application\Alertes;

/** Alertes ouvertes correspondant au filtre, total ouvert du périmètre (filtre ignoré) et alertes les plus récemment closes (le filtre ne s'y applique pas) ; `reportees` : onglet « Reportées » du chef de projet (vide pour le directeur, à qui elles apparaissent dans `ouvertes`). */
final readonly class ListeAlertes
{
    /**
     * @param list<AlerteExpliquee> $ouvertes
     * @param list<AlerteExpliquee> $closes
     * @param list<AlerteExpliquee> $reportees
     */
    public function __construct(public array $ouvertes, public int $totalOuvertes, public array $closes, public array $reportees = []) {}
}
