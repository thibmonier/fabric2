<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Presentation\Api;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\Projet\Application\FilNotes\FilNotes;
use App\Projet\Application\FilNotes\FilNotesHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/** @implements ProviderInterface<NoteApi> */
final readonly class NotesProvider implements ProviderInterface
{
    public function __construct(private DroitProjets $droit, private VoirProjetHandler $voir, private FilNotesHandler $fil) {}

    /** @return list<NoteApi> */
    public function provide(Operation $operation, array $uriVariables = [], array $context = []): array
    {
        $projetId = \is_string($uriVariables['projetId'] ?? null) ? $uriVariables['projetId'] : '';
        try {
            $this->droit->exigerVoirOuIgnorer(($this->voir)($projetId));
            $requete = $context['request'] ?? null;
            $requete = $requete instanceof Request ? $requete : new Request();

            return array_map(NoteApi::depuisVue(...), ($this->fil)(new FilNotes($projetId, $requete->query->getString('q'), $requete->query->getString('type')))->notes);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } catch (ChampsInvalides $erreur) {
            throw new UnprocessableEntityHttpException($erreur->getMessage(), $erreur);
        }
    }
}
