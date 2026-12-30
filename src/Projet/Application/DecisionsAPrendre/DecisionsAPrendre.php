<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\DecisionsAPrendre;

/** Le bloc « Décisions à prendre » de l'accueil du directeur : l'écran et l'API lisent exactement cet objet. */
final readonly class DecisionsAPrendre
{
    /**
     * @param list<DecisionAPrendre> $decisions les projets critiques d'abord, puis les arbitrages ouverts par échéance
     * @param list<ProjetASurveiller> $aSurveiller
     * @param int $projets nombre de projets du portefeuille
     * @param int $aRelancer projets à surveiller dont le chef de projet n'a pas enregistré son point cette semaine
     */
    public function __construct(public array $decisions, public int $projetsCritiques, public int $projets, public int $arbitragesOuverts, public array $aSurveiller, public int $aRelancer) {}
}
