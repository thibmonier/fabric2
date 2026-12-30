<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\DecisionsAPrendre;

use App\Projet\Domain\StatutCalcule;

/**
 * Une décision : un projet critique, ou une demande d'arbitrage ouverte. Aucun montant : la dérive est un pourcentage, la marge n'y figure pas (US-008).
 * La variation de la semaine et la tendance viennent de la liste des projets (mêmes données) ; une valeur manquante reste nulle, jamais zéro.
 * L'échéance n'existe que pour un arbitrage ; pour un projet analysé elle porte la date de l'analyse du chef de projet.
 */
final readonly class DecisionAPrendre
{
    /**
     * @param list<string>  $options
     * @param ?string       $variationSemaineJours atterrissage d'aujourd'hui moins celui du dimanche précédent, en jours (texte à 2 décimales, signé) ; nul sans historique
     * @param list<?string> $tendance              atterrissage en jours à la fin des 8 dernières semaines, du plus ancien au plus récent ; vide sans historique
     * @param ?string       $venduJours            budget vendu en jours, repère pointillé de la courbe
     */
    public function __construct(
        public string $projetId,
        public string $projetNom,
        public string $client,
        public ?StatutCalcule $sante,
        public ?string $derivePourcentage,
        public NatureDecision $nature,
        public bool $critique,
        public ?string $cause,
        public array $options,
        public ?\DateTimeImmutable $echeance,
        public bool $enRetard,
        public ?string $arbitrageId,
        public ?\DateTimeImmutable $analyseLe = null,
        public ?string $variationSemaineJours = null,
        public array $tendance = [],
        public ?string $venduJours = null,
    ) {}
}
