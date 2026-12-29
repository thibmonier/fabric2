<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveau;
use App\Projet\Application\PointHebdoNouveau\PointHebdoNouveauHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProviderInterface<PointHebdoNouveauApi> */
final readonly class PointHebdoNouveauProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private PointHebdoNouveauHandler $nouveau) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): PointHebdoNouveauApi
    {
        $id = $uriVariables['id'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerSaisirPointHebdo($projet);

        return PointHebdoNouveauApi::depuis(($this->nouveau)(new PointHebdoNouveau($projet->id)));
    }
}
