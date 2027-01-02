<?php

declare(strict_types=1);

// Story: US-016, US-017, US-054

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\CollectionOperationInterface;
use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\Alertes\DetailAlerteHandler;
use App\Projet\Application\Alertes\ListerAlertesHandler;
use App\Projet\Domain\AlerteInconnue;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<AlerteApi> */
final readonly class AlerteProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private ListerAlertesHandler $lister, private DetailAlerteHandler $detail) {}

    /** @return list<AlerteApi>|AlerteApi */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array|AlerteApi
    {
        if ($operation instanceof CollectionOperationInterface) {
            $this->droit->exigerPiloter();

            $liste = ($this->lister)();
            $requete = $context['request'] ?? null;
            $reportees = $requete instanceof Request && $requete->query->getBoolean('reportees');

            return array_map(AlerteApi::depuis(...), $reportees ? $liste->reportees : $liste->ouvertes);
        }

        $id = $uriVariables['id'] ?? null;
        try {
            $alerte = ($this->detail)(\is_string($id) ? $id : '');
        } catch (AlerteInconnue $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoirOuIgnorer($alerte->alerte);

        return AlerteApi::depuis($alerte);
    }
}
