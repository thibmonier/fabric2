<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\PreparerPoint\PreparerPointCpDp;
use App\Projet\Application\PreparerPoint\PreparerPointCpDpHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\IaDesactivee;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/** @implements ProcessorInterface<null, PreparationPointApi> */
final readonly class PreparationPointProcessor implements ProcessorInterface
{
    public function __construct(
        private DroitProjets $droit,
        private AuteurConnecte $auteur,
        private VoirProjetHandler $voir,
        private PreparerPointCpDpHandler $preparer,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PreparationPointApi
    {
        $id = $uriVariables['projetId'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
            $this->droit->exigerPreparerPoint($projet);
            $requete = $context['request'] ?? null;
            'json' === ($requete instanceof Request ? $requete->getContentTypeFormat() : null) || throw new UnsupportedMediaTypeHttpException('Content-Type application/json attendu.');

            return PreparationPointApi::depuis($projet->id, ($this->preparer)(new PreparerPointCpDp($this->auteur->code(), $projet->id)));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (IaDesactivee $erreur) {
            throw new ServiceUnavailableHttpException(null, $erreur->getMessage(), $erreur);
        } catch (PlafondIaAtteint $erreur) {
            throw new TooManyRequestsHttpException(null, $erreur->getMessage(), $erreur);
        } catch (FournisseurIndisponible $erreur) {
            throw new HttpException(502, $erreur->getMessage());
        }
    }
}
