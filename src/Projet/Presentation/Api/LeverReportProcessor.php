<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Alertes\DetailAlerteHandler;
use App\Projet\Application\Alertes\LeverReport;
use App\Projet\Application\Alertes\LeverReportHandler;
use App\Projet\Domain\AlerteInconnue;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProcessorInterface<null, null> */
final readonly class LeverReportProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private DetailAlerteHandler $detail, private LeverReportHandler $lever) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): null
    {
        $id = \is_string($uriVariables['id'] ?? null) ? $uriVariables['id'] : '';
        try {
            $this->droit->exigerTraiterAlerte(($this->detail)($id)->alerte);
            ($this->lever)(new LeverReport($id));

            return null;
        } catch (AlerteInconnue $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}
