<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Alertes\AccuserAlerte;
use App\Projet\Application\Alertes\AccuserAlerteHandler;
use App\Projet\Application\Alertes\DetailAlerteHandler;
use App\Projet\Domain\AlerteInconnue;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProcessorInterface<null, AlerteApi> */
final readonly class AccuserAlerteProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private AuteurConnecte $auteur, private DetailAlerteHandler $detail, private AccuserAlerteHandler $accuser) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AlerteApi
    {
        $id = \is_string($uriVariables['id'] ?? null) ? $uriVariables['id'] : '';
        try {
            // L'alerte est résolue par son identifiant, puis son projet doit être celui de la personne : 403 sinon, rien n'est écrit.
            $this->droit->exigerTraiterAlerte(($this->detail)($id)->alerte);
            ($this->accuser)(new AccuserAlerte($id, $this->auteur->code()));

            return AlerteApi::depuis(($this->detail)($id));
        } catch (AlerteInconnue $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}
