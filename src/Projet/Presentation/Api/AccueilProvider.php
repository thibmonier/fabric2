<?php

declare(strict_types=1);

// Story: US-017, US-018, US-055

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Domain\EcheanceAVenir;
use App\Projet\Presentation\Accueil\ComposerAccueil;

/** @implements ProviderInterface<AccueilApi> */
final readonly class AccueilProvider implements ProviderInterface
{
    public function __construct(private ComposerAccueil $accueil) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AccueilApi
    {
        $accueil = ($this->accueil)();
        $alertes = $accueil->alertes;

        return new AccueilApi(
            $accueil->synthese->agregats->projets,
            ['total' => $alertes->total, 'alertes' => array_map(AlerteApi::depuis(...), $alertes->alertes)],
            null === $accueil->decisions ? null : DecisionsApi::depuis($accueil->decisions),
            null === $accueil->aFaire ? null : ActionsSemaineApi::depuis($accueil->aFaire),
            null === $accueil->facture || null === $accueil->tempsSaisis ? null : SuiviSemaineApi::depuis($accueil->facture, $accueil->tempsSaisis),
            null === $accueil->margePerdue ? null : MargePerdueApi::depuis($accueil->margePerdue),
            array_map(static fn(EcheanceAVenir $e): array => ['type' => $e->type->value, 'typeLibelle' => $e->type->libelle(), 'date' => $e->date->format('Y-m-d'), 'projetId' => $e->projetId, 'projetNom' => $e->projetNom, 'libelle' => $e->libelle], $accueil->prochainesEcheances->echeances ?? []),
            null === $accueil->dernierControle ? null : ($accueil->controleDetaille ? ControleAlertesApi::controle($accueil->dernierControle) : ControleAlertesApi::horodatage($accueil->dernierControle)),
        );
    }
}
