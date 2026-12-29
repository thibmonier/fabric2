<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Arbitrage\ConsulterArbitrageHandler;
use App\Projet\Application\Arbitrage\RetirerArbitrage;
use App\Projet\Application\Arbitrage\RetirerArbitrageHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ArbitrageDejaTranche;
use App\Projet\Domain\ArbitrageInconnu;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/** @implements ProcessorInterface<null, ArbitrageApi> */
final readonly class RetirerArbitrageProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private ConsulterArbitrageHandler $consulter, private VoirProjetHandler $voir, private RetirerArbitrageHandler $retirer) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ArbitrageApi
    {
        $id = \is_string($uriVariables['id'] ?? null) ? $uriVariables['id'] : '';
        try {
            $this->droit->exigerDemanderArbitrage(($this->voir)(($this->consulter)($id)->projetId));

            return ArbitrageApi::depuis(($this->retirer)(new RetirerArbitrage($id)));
        } catch (ArbitrageInconnu|ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ArbitrageDejaTranche $erreur) {
            throw new ConflictHttpException($erreur->getMessage(), $erreur);
        }
    }
}
