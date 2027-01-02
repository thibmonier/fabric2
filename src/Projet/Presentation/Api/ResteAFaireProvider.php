<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\ResteAFaire\HistoriqueResteAFaireHandler;
use App\Projet\Application\ResteAFaire\ProjetDuLotHandler;
use App\Projet\Domain\LotInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<ResteAFaireApi> */
final readonly class ResteAFaireProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private ProjetDuLotHandler $projetDuLot, private HistoriqueResteAFaireHandler $historique) {}

    /** @return list<ResteAFaireApi> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $lotId = \is_string($uriVariables['lotId'] ?? null) ? $uriVariables['lotId'] : '';
        try {
            $this->droit->exigerVoirOuIgnorer(($this->projetDuLot)($lotId));
        } catch (LotInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }

        return array_map(ResteAFaireApi::depuis(...), ($this->historique)($lotId));
    }
}
