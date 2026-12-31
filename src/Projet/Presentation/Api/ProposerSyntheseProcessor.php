<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\ProposerSynthese\ProposerSynthese;
use App\Projet\Application\ProposerSynthese\ProposerSyntheseHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\Ia\FournisseurIndisponible;
use App\Projet\Domain\Ia\IaDesactivee;
use App\Projet\Domain\Ia\PlafondIaAtteint;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, SyntheseApi> */
final readonly class ProposerSyntheseProcessor implements ProcessorInterface
{
    public function __construct(
        private DroitProjets $droit,
        private AuteurConnecte $auteur,
        private VoirProjetHandler $voir,
        private ProposerSyntheseHandler $proposer,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): SyntheseApi
    {
        $id = $uriVariables['projetId'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
            $this->droit->exigerSaisirPointHebdo($projet);
            $corps = CorpsPointHebdo::lire($context['request'] ?? null);
            $commande = new ProposerSynthese($this->auteur->code(), CorpsPointHebdo::texteObligatoire($corps, 'statutGlobal'), CorpsPointHebdo::texteFacultatif($corps, 'justification'), CorpsPointHebdo::cotations($corps['cotations'] ?? null), CorpsPointHebdo::texteFacultatif($corps, 'notes'));

            return SyntheseApi::depuis($projet->id, ($this->proposer)($commande));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (PointHebdoInvalide $erreur) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : %s', $erreur->champ, $erreur->getMessage()), $erreur);
        } catch (IaDesactivee $erreur) {
            throw new ServiceUnavailableHttpException(null, $erreur->getMessage(), $erreur);
        } catch (PlafondIaAtteint $erreur) {
            throw new TooManyRequestsHttpException(null, $erreur->getMessage(), $erreur);
        } catch (FournisseurIndisponible $erreur) {
            throw new HttpException(502, $erreur->getMessage());
        }
    }
}
