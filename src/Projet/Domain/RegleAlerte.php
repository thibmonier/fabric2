<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Une règle du CDC §10 : pure, sans horloge ni base. Sans donnée de référence, elle ne produit aucune alerte. */
interface RegleAlerte
{
    public function code(): string;

    public function evaluer(FaitsProjet $faits, SeuilsRegle $seuils): ?ResultatRegle;
}
