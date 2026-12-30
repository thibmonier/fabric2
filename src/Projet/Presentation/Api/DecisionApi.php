<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Presentation\Api;

use App\Projet\Application\DecisionsAPrendre\DecisionAPrendre;

/** Une décision à prendre : un projet critique ou une demande d'arbitrage ouverte. Aucun montant : la marge n'y figure pas. */
final readonly class DecisionApi
{
    /**
     * @param ?string      $sante             `rouge`, `orange` ou `vert` ; nul si le projet n'a jamais été évalué
     * @param ?string      $derivePourcentage dérive en % du budget, décimale en texte avec un point ; nulle si non calculable
     * @param string       $nature            `arbitrage` (réponse attendue), `analyse` (décider sur l'analyse du chef de projet) ou `sans_analyse` (aucune analyse cette semaine)
     * @param ?string      $cause             question de l'arbitrage ou synthèse du point hebdomadaire ; nulle sans analyse
     * @param list<string> $options           options de l'arbitrage ; vide hors arbitrage
     * @param ?string      $echeance          échéance souhaitée de l'arbitrage (AAAA-MM-JJ)
     * @param ?string      $arbitrageId       demande à laquelle répondre (POST /arbitrages/{id}/reponse)
     * @param ?string      $analyseLe         date de l'analyse du chef de projet (ISO 8601)
     * @param ?string      $variationSemaineJours variation de l'atterrissage depuis le dimanche précédent, en jours (signée, 2 décimales) ; nulle sans historique
     * @param list<?string> $tendance         atterrissage en jours à la fin des 8 dernières semaines, du plus ancien au plus récent ; nul là où l'historique manque
     * @param ?string      $venduJours        budget vendu en jours (repère de la courbe)
     */
    public function __construct(
        public string $projetId,
        public string $projetNom,
        public string $client,
        public ?string $sante,
        public ?string $derivePourcentage,
        public string $nature,
        public string $actionLibelle,
        public bool $critique,
        public ?string $cause,
        public array $options,
        public ?string $echeance,
        public bool $enRetard,
        public ?string $arbitrageId,
        public ?string $analyseLe,
        public ?string $variationSemaineJours = null,
        public array $tendance = [],
        public ?string $venduJours = null,
    ) {}

    public static function depuis(DecisionAPrendre $d): self
    {
        return new self(
            $d->projetId,
            $d->projetNom,
            $d->client,
            $d->sante?->value,
            $d->derivePourcentage,
            $d->nature->value,
            $d->nature->libelleAction(),
            $d->critique,
            $d->cause,
            $d->options,
            $d->echeance?->format('Y-m-d'),
            $d->enRetard,
            $d->arbitrageId,
            $d->analyseLe?->format(\DATE_ATOM),
            $d->variationSemaineJours,
            $d->tendance,
            $d->venduJours,
        );
    }
}
