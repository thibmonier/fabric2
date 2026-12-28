<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Infrastructure\Ecriture;

use App\Integration\Domain\LigneImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\TypeObjet;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/** Stratégie d'écriture d'un type d'objet ; l'ajout d'un type n'ouvre pas la modification de DbalEcritureDonnees. */
#[AutoconfigureTag('app.integration.ecrivain')]
interface EcrivainObjets
{
    public function type(): TypeObjet;

    /**
     * @param list<LigneImport> $lignes lignes déjà validées
     *
     * @return list<ProblemeLigne>
     */
    public function ecrire(string $sourceId, array $lignes): array;
}
