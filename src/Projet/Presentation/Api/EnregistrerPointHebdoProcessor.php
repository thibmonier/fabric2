<?php

declare(strict_types=1);

// Story: US-011

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdo;
use App\Projet\Application\EnregistrerPointHebdo\EnregistrerPointHebdoHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\PointHebdoDejaEnregistre;
use App\Projet\Domain\PointHebdoInvalide;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, PointHebdoApi> */
final readonly class EnregistrerPointHebdoProcessor implements ProcessorInterface
{
    public function __construct(
        private DroitProjets $droit,
        private AuteurConnecte $auteur,
        private VoirProjetHandler $voir,
        private EnregistrerPointHebdoHandler $enregistrer,
    ) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): PointHebdoApi
    {
        $id = $uriVariables['projetId'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
            $this->droit->exigerSaisirPointHebdo($projet);
            $corps = $this->corps($context['request'] ?? null);

            return PointHebdoApi::depuis(($this->enregistrer)(new EnregistrerPointHebdo($projet->id, $corps['synthese'], $this->auteur->code())));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (PointHebdoDejaEnregistre $erreur) {
            throw new ConflictHttpException($erreur->getMessage(), $erreur);
        } catch (PointHebdoInvalide $erreur) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : %s', $erreur->champ, $erreur->getMessage()), $erreur);
        }
    }

    /** @return array{synthese: ?string} */
    private function corps(mixed $requete): array
    {
        if (!$requete instanceof Request) {
            throw new BadRequestHttpException('Requête JSON attendue.');
        }
        try {
            $donnees = $requete->toArray();
        } catch (\Throwable $erreur) {
            throw new UnprocessableEntityHttpException('Corps JSON invalide.', $erreur);
        }
        $synthese = $donnees['synthese'] ?? null;
        if (null !== $synthese && !\is_string($synthese)) {
            throw new UnprocessableEntityHttpException('Champ « synthese » : texte attendu.');
        }

        return ['synthese' => $synthese];
    }
}
