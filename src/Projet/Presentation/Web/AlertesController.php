<?php

declare(strict_types=1);

// Story: US-017

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Alertes\DetailAlerteHandler;
use App\Projet\Application\Alertes\ListerAlertesHandler;
use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Projet\Domain\AlerteInconnue;
use App\Projet\Domain\FiltreAlertes;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Presentation\DroitProjets;
use App\Shared\Domain\Horloge;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/** Liste des alertes du périmètre et détail d'une alerte : mêmes handlers et mêmes droits que l'API. */
#[AsController]
final readonly class AlertesController
{
    /** Anciennetés proposées par la maquette, en jours minimum. */
    private const array ANCIENNETES = ['7' => '7 jours et plus', '30' => '30 jours et plus'];

    public function __construct(
        private Environment $twig,
        private DroitProjets $droit,
        private ListerAlertesHandler $lister,
        private DetailAlerteHandler $detail,
        private ListerProjetsHandler $projets,
        private Horloge $horloge,
    ) {}

    #[Route('/alertes', name: 'alertes', methods: ['GET'])]
    public function liste(Request $requete, string $onglet = 'ouvertes'): Response
    {
        $this->droit->exigerPiloter();
        $filtre = $this->filtre($requete);
        $alertes = ($this->lister)($filtre);

        // Le directeur voit tout, reportées comprises : l'onglet « Reportées » est celui du chef de projet (ADR-013).
        // shortcut: le directeur est reconnu à son droit de décision (seul profil au périmètre « tous »), à remplacer par un droit dédié s'il en existe un autre.
        $onglets = !$this->droit->peutVoirDecisions();

        return new Response($this->twig->render('alertes/index.html.twig', [
            'onglets' => $onglets,
            'onglet' => $onglets ? $onglet : 'ouvertes',
            'alertes' => $alertes,
            'filtre' => $filtre,
            'anciennetes' => self::ANCIENNETES,
            'projets' => array_map(static fn($p): array => ['id' => $p->projet->id, 'nom' => $p->projet->nom], ($this->projets)()),
            'maintenant' => $this->horloge->maintenant(),
        ]));
    }

    /** Onglet « Reportées » du chef de projet ; le directeur, qui voit tout dans la liste, retombe sur les ouvertes. */
    #[Route('/alertes/reportees', name: 'alertes_reportees', methods: ['GET'])]
    public function reportees(Request $requete): Response
    {
        return $this->liste($requete, 'reportees');
    }

    #[Route('/alertes/{id}', name: 'alerte_voir', requirements: ['id' => '(?!reportees$)[^/]+'], methods: ['GET'])]
    public function voir(string $id, Request $requete): Response
    {
        try {
            $alerte = ($this->detail)($id);
        } catch (AlerteInconnue $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoirOuIgnorer($alerte->alerte);

        return new Response($this->twig->render('alertes/voir.html.twig', ['alerte' => $alerte, 'maintenant' => $this->horloge->maintenant(), 'ouvrirReport' => $requete->query->getBoolean('reporter')]));
    }

    /** Une valeur de filtre inconnue est ignorée : la liste complète s'affiche, jamais une erreur. */
    private function filtre(Request $requete): FiltreAlertes
    {
        $anciennete = $requete->query->getString('anciennete');
        $projet = $requete->query->getString('projet');

        return new FiltreAlertes(
            match ($requete->query->getString('gravite')) {
                'critique' => NiveauAlerte::Rouge,
                'a_surveiller' => NiveauAlerte::Orange,
                default => null,
            },
            \array_key_exists($anciennete, self::ANCIENNETES) ? (int) $anciennete : null,
            '' === $projet ? null : $projet,
        );
    }
}
