<?php

declare(strict_types=1);

// Story: US-003, US-006, US-007, US-033

namespace App\Projet\Presentation\Web;

use App\Projet\Application\ListerProjets\ListerProjets;
use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Projet\Application\ResteAFaire\HistoriqueResteAFaireHandler;
use App\Projet\Application\ResteAFaire\LotsDuProjetHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/** Écran des projets : mêmes handlers et mêmes droits (ProjetVoter) que l'API. Aucune règle métier ici. */
#[AsController]
final readonly class ProjetsController
{
    public function __construct(
        private Environment $twig,
        private DroitProjets $droit,
        private ListerProjetsHandler $lister,
        private VoirProjetHandler $voir,
        private LotsDuProjetHandler $lots,
        private HistoriqueResteAFaireHandler $historique,
    ) {}

    #[Route('/projets', name: 'projets', methods: ['GET'])]
    public function liste(Request $requete): Response
    {
        $this->droit->exigerListe();
        $tri = ColonneTri::depuis($requete->query->getString('tri'));
        $descendant = 'desc' === $requete->query->getString('ordre');

        return new Response($this->twig->render('projets/index.html.twig', [
            'projets' => ($this->lister)(new ListerProjets($tri, $descendant)),
            'tri' => $tri->value,
            'ordre' => $descendant ? 'desc' : 'asc',
        ]));
    }

    #[Route('/projets/{id}', name: 'projet_voir', methods: ['GET'])]
    public function voir(string $id): Response
    {
        try {
            $projet = ($this->voir)($id);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoir($projet);

        $lots = ($this->lots)($projet->id);

        return new Response($this->twig->render('projets/voir.html.twig', [
            'projet' => $projet,
            'lots' => $lots,
            'lotHistorique' => $lots[0] ?? null,
            'saisies' => [] === $lots ? [] : ($this->historique)($lots[0]->id),
        ]));
    }
}
