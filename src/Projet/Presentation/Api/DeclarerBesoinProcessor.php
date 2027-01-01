<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Projet\Application\Besoin\DeclarerBesoin;
use App\Projet\Application\Besoin\DeclarerBesoinHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProcessorInterface<null, BesoinApi> */
final readonly class DeclarerBesoinProcessor implements ProcessorInterface
{
    public function __construct(private DroitProjets $droit, private AuteurConnecte $auteur, private VoirProjetHandler $voir, private DeclarerBesoinHandler $declarer) {}

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): BesoinApi
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        try {
            $this->droit->exigerDeclarerBesoin(($this->voir)($projetId));
            $corps = Corps::json($context['request'] ?? null);

            return BesoinApi::depuis(($this->declarer)(new DeclarerBesoin(
                $projetId,
                self::texte($corps['profil'] ?? null, 'profil'),
                self::texte($corps['jours'] ?? null, 'jours'),
                self::texte($corps['du'] ?? null, 'du'),
                self::texte($corps['au'] ?? null, 'au'),
                self::texte($corps['certitude'] ?? null, 'certitude'),
                $this->auteur->code(),
            )));
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ChampsInvalides $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }

    /** Un nombre JSON (3.5) vaut son texte : le domaine valide le pas et les bornes. */
    private static function texte(mixed $valeur, string $champ): string
    {
        if (null !== $valeur && !\is_string($valeur) && !\is_int($valeur) && !\is_float($valeur)) {
            throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : texte attendu.', $champ));
        }

        return null === $valeur ? '' : (string) $valeur;
    }
}
