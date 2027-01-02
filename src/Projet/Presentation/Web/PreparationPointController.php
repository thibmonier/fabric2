<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Presentation\Web;

use App\Projet\Application\SanteProjet\SanteDuProjetHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * Écran « Préparer le point CP / DP » (maquette preparation-point*), sous l'onglet « Point hebdomadaire » de la fiche.
 * Mêmes droits que l'API : PROJET_PREPARER_POINT (directeur dans son périmètre) ; pour tout autre profil, y compris le chef
 * de projet responsable, le projet « n'existe pas » (404). La page ne lit rien : le composant appelle le handler à la demande.
 */
#[AsController]
final readonly class PreparationPointController
{
    public function __construct(
        private Environment $twig,
        private DroitProjets $droit,
        private VoirProjetHandler $voir,
        private SanteDuProjetHandler $sante,
    ) {}

    #[Route('/projets/{id}/preparation-point', name: 'projet_preparation_point', methods: ['GET'])]
    public function __invoke(string $id): Response
    {
        try {
            $projet = ($this->voir)($id);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerPreparerPoint($projet);

        return new Response($this->twig->render('projets/preparation_point.html.twig', [
            'projet' => $projet,
            'titre' => 'Préparer le point CP / DP',
            'onglet' => 'point-hebdomadaire',
            'sante' => ($this->sante)($projet->id),
        ]));
    }
}
