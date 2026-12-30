<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Presentation\Api;

use App\Projet\Application\DecisionsAPrendre\DecisionsAPrendre;

/** Le bloc « Décisions à prendre » de l'accueil du directeur, tel que l'écran le montre : mêmes décisions, même ordre. */
final readonly class DecisionsApi
{
    /**
     * @param int                    $projets          projets du portefeuille
     * @param int                    $projetsCritiques projets rouges : chacun est une décision, analysé ou non
     * @param int                    $arbitragesOuverts demandes d'arbitrage à trancher
     * @param int                    $aRelancer        projets à surveiller sans point hebdomadaire cette semaine
     * @param list<DecisionApi>      $decisions        les projets critiques d'abord, puis les arbitrages par échéance
     * @param list<array{id: string, nom: string}> $aSurveiller projets orange déjà analysés par leur chef de projet, sans décision attendue
     */
    public function __construct(public int $projets, public int $projetsCritiques, public int $arbitragesOuverts, public int $aRelancer, public array $decisions, public array $aSurveiller) {}

    public static function depuis(DecisionsAPrendre $d): self
    {
        return new self(
            $d->projets,
            $d->projetsCritiques,
            $d->arbitragesOuverts,
            $d->aRelancer,
            array_map(DecisionApi::depuis(...), $d->decisions),
            array_map(static fn($p): array => ['id' => $p->id, 'nom' => $p->nom], $d->aSurveiller),
        );
    }
}
