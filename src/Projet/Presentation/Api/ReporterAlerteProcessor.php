<?php

declare(strict_types=1);

// Story: US-054

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Alertes\DetailAlerteHandler;
use App\Projet\Application\Alertes\ReporterAlerte;
use App\Projet\Application\Alertes\ReporterAlerteHandler;
use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, AlerteApi> */
final readonly class ReporterAlerteProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private DetailAlerteHandler $detail, private ReporterAlerteHandler $reporter) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AlerteApi
    {
        $id = \is_string($uriVariables['id'] ?? null) ? $uriVariables['id'] : '';
        try {
            $this->droit->exigerTraiterAlerte(($this->detail)($id)->alerte);
            $date = Corps::json($context['request'] ?? null)['jusquAu'] ?? null;
            if (null !== $date && !\is_string($date)) {
                throw new UnprocessableEntityHttpException('Champ « jusquAu » : texte AAAA-MM-JJ attendu.');
            }
            ($this->reporter)(new ReporterAlerte($id, $date));

            return AlerteApi::depuis(($this->detail)($id));
        } catch (AlerteInconnue $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ChampsInvalides $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }
}
