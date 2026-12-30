<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Arbitrage\ConsulterArbitrageHandler;
use App\Projet\Application\Arbitrage\RepondreArbitrage;
use App\Projet\Application\Arbitrage\RepondreArbitrageHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ArbitrageDejaTranche;
use App\Projet\Domain\ArbitrageInconnu;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, ArbitrageApi> */
final readonly class RepondreArbitrageProcessor implements ProcessorInterface
{
    public function __construct(
        private DroitProjets $droit,
        private AuteurConnecte $auteur,
        private ConsulterArbitrageHandler $consulter,
        private VoirProjetHandler $voir,
        private RepondreArbitrageHandler $repondre,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ArbitrageApi
    {
        $id = \is_string($uriVariables['id'] ?? null) ? $uriVariables['id'] : '';
        try {
            $projet = ($this->voir)(($this->consulter)($id)->projetId);
            $this->droit->exigerVoirOuIgnorer($projet);
            $this->droit->exigerRepondreArbitrage($projet);
            $corps = Corps::json($context['request'] ?? null);
            $option = $corps['option'] ?? null;
            $commentaire = $corps['commentaire'] ?? null;
            if (!\is_int($option)) {
                throw new ChampsInvalides(['option' => 'Rang (nombre entier à partir de 1) de l\'option retenue obligatoire.']);
            }
            if (null !== $commentaire && !\is_string($commentaire)) {
                throw new ChampsInvalides(['commentaire' => 'Texte attendu.']);
            }

            return ArbitrageApi::depuis(($this->repondre)(new RepondreArbitrage($id, $option, $commentaire, $this->auteur->code())));
        } catch (ArbitrageInconnu|ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ArbitrageDejaTranche $erreur) {
            throw new ConflictHttpException($erreur->getMessage(), $erreur);
        } catch (ChampsInvalides $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }
}
