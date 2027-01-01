<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\ConsulterTemps\ConsulterTemps;
use App\Projet\Application\ConsulterTemps\ConsulterTempsHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<TempsApi> */
final readonly class TempsProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private ConsulterTempsHandler $temps) {}

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): TempsApi
    {
        $id = $uriVariables['id'] ?? null;
        try {
            $projet = ($this->voir)(\is_string($id) ? $id : '');
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoirOuIgnorer($projet);
        $requete = $context['request'] ?? null;

        try {
            return TempsApi::depuis(($this->temps)(new ConsulterTemps($projet->id, self::parametre($requete, 'decoupage') ?? 'personne', self::parametre($requete, 'du'), self::parametre($requete, 'au'))));
        } catch (ChampsInvalides $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }

    /** Un paramètre de la requête en texte ; un tableau (`du[]=…`) est refusé plutôt que converti. */
    private static function parametre(mixed $requete, string $nom): ?string
    {
        if (!$requete instanceof Request || !$requete->query->has($nom)) {
            return null;
        }
        $valeur = $requete->query->all()[$nom];

        return \is_string($valeur) ? $valeur : throw new UnprocessableEntityHttpException(\sprintf('Champ « %s » : texte attendu.', $nom));
    }
}
