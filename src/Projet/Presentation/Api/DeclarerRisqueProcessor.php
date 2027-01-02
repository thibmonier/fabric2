<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Risques\DeclarerRisque;
use App\Projet\Application\Risques\DeclarerRisqueHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, RisqueApi> */
final readonly class DeclarerRisqueProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private AuteurConnecte $auteur, private VoirProjetHandler $voir, private DeclarerRisqueHandler $declarer) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): RisqueApi
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        try {
            $this->droit->exigerGererRisques(($this->voir)($projetId));
            $corps = Corps::json($context['request'] ?? null);

            return RisqueApi::depuis(($this->declarer)(new DeclarerRisque(
                $projetId,
                self::texte($corps['libelle'] ?? null, 'libelle'),
                self::texte($corps['gravite'] ?? null, 'gravite'),
                self::texte($corps['action'] ?? null, 'action'),
                self::texte($corps['responsable'] ?? null, 'responsable'),
                self::texte($corps['echeance'] ?? null, 'echeance'),
                $this->auteur->code(),
            )));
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
}
