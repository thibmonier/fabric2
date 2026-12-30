<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Acces\Application\UtilisateurCourant;
use App\Projet\Application\Accueil\SyntheseProjetsHandler;
use App\Projet\Application\Alertes\AlertesPrioritairesHandler;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/** @implements ProviderInterface<AccueilApi> */
final readonly class AccueilProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private UtilisateurCourant $utilisateur, private SyntheseProjetsHandler $synthese, private AlertesPrioritairesHandler $alertes) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): AccueilApi
    {
        $this->droit->exigerListe();
        $utilisateur = $this->utilisateur->obtenir() ?? throw new AccessDeniedException();
        $alertes = ($this->alertes)();

        return new AccueilApi(
            $utilisateur->role->value,
            ($this->synthese)()->agregats->projets,
            ['total' => $alertes->total, 'alertes' => array_map(static fn($a): AlerteApi => AlerteApi::depuis($a), $alertes->alertes)],
        );
    }
}
