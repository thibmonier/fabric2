<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Arbitrage\DemanderArbitrage;
use App\Projet\Application\Arbitrage\DemanderArbitrageHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, ArbitrageApi> */
final readonly class DemanderArbitrageProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private AuteurConnecte $auteur, private VoirProjetHandler $voir, private DemanderArbitrageHandler $demander) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): ArbitrageApi
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        try {
            $this->droit->exigerDemanderArbitrage(($this->voir)($projetId));
            $corps = Corps::json($context['request'] ?? null);

            return ArbitrageApi::depuis(($this->demander)(new DemanderArbitrage($projetId, self::texte($corps['cause'] ?? null, 'cause'), self::options($corps['options'] ?? null), self::texte($corps['echeance'] ?? null, 'echeance'), $this->auteur->code())));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ChampsInvalides $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }

    private static function texte(mixed $valeur, string $champ): string
    {
        if (null !== $valeur && !\is_string($valeur)) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : texte attendu.', $champ));
        }

        return $valeur ?? '';
    }

    /** @return list<string> */
    private static function options(mixed $valeur): array
    {
        if (null === $valeur) {
            return [];
        }
        if (!\is_array($valeur) || !array_is_list($valeur) || [] !== array_filter($valeur, static fn(mixed $o): bool => !\is_string($o))) {
            throw new UnprocessableEntityHttpException('Champ « options » : liste de textes attendue.');
        }

        /** @var list<string> $valeur */
        return $valeur;
    }
}
