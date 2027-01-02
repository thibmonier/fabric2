<?php

declare(strict_types=1);

// Story: US-003, US-006, US-007, US-009, US-010, US-011, US-013, US-031, US-033, US-034, US-061

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Arbitrage\ArbitragesDuProjetHandler;
use App\Projet\Application\FilNotes\FilNotes;
use App\Projet\Application\FilNotes\FilNotesHandler;
use App\Projet\Application\ListerProjets\ListerProjets;
use App\Projet\Application\ListerProjets\ListerProjetsHandler;
use App\Projet\Application\ProchainJalon\ProchainJalonHandler;
use App\Projet\Application\ResteAFaire\HistoriqueResteAFaireHandler;
use App\Projet\Application\ResteAFaire\LignesHistorique;
use App\Projet\Application\ResteAFaire\LotsDuProjetHandler;
use App\Projet\Application\SanteProjet\SanteDuProjetHandler;
use App\Projet\Application\Staffing\ConfronterStaffingHandler;
use App\Projet\Application\Staffing\ConsulterStaffingHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\LotResume;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use App\Projet\Presentation\EcheancierProjet;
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
        private EcheancierProjet $echeancier,
        private ConsulterStaffingHandler $staffing,
        private ProchainJalonHandler $prochainJalon,
        private SanteDuProjetHandler $sante,
        private FilNotesHandler $notes,
        private ArbitragesDuProjetHandler $arbitrages,
        private ConfronterStaffingHandler $confrontation,
    ) {}

    #[Route('/projets', name: 'projets', methods: ['GET'])]
    public function liste(Request $requete): Response
    {
        $this->droit->exigerListe();
        $tri = ColonneTri::depuis($requete->query->getString('tri'));
        // Sans ordre demandé, la dérive part du pire (décroissante) ; les autres colonnes, de A à Z.
        $ordre = $requete->query->getString('ordre');
        $descendant = '' === $ordre ? ColonneTri::Derive === $tri : 'desc' === $ordre;
        $recherche = trim($requete->query->getString('q'));

        return new Response($this->twig->render('projets/index.html.twig', [
            'projets' => ($this->lister)(new ListerProjets($tri, $descendant, '' === $recherche ? null : $recherche)),
            'recherche' => $recherche,
            'tri' => $tri->value,
            'ordre' => $descendant ? 'desc' : 'asc',
        ]));
    }

    #[Route('/projets/{id}', name: 'projet_voir', methods: ['GET'])]
    public function voir(string $id): Response
    {
        $projet = $this->projet($id);

        return new Response($this->twig->render('projets/voir.html.twig', [
            'projet' => $projet,
            'peutRemplirPoint' => $this->droit->peutSaisirPointHebdo($projet),
            'peutPreparerPoint' => $this->droit->peutPreparerPoint($projet),
            'echeancier' => ($this->echeancier)($projet),
            'staffing' => ($this->staffing)($projet->id),
            'confrontation' => ($this->confrontation)($projet->id),
            'prochainJalon' => ($this->prochainJalon)($projet->id),
            'sante' => ($this->sante)($projet->id),
            'dernieresNotes' => \array_slice(($this->notes)(new FilNotes($projet->id))->notes, 0, 3),
            'arbitrages' => ($this->arbitrages)($projet->id),
            'peutDemanderArbitrage' => $this->droit->peutDemanderArbitrage($projet),
        ]));
    }

    /** Point hebdomadaire : réservé au chef de projet du projet (mêmes droits que l'API) ; le composant revérifie à chaque action. */
    #[Route('/projets/{id}/point-hebdomadaire', name: 'projet_point_hebdo', methods: ['GET'])]
    public function pointHebdo(string $id): Response
    {
        $projet = $this->projet($id);
        $this->droit->exigerSaisirPointHebdo($projet);

        return new Response($this->twig->render('projets/point_hebdo.html.twig', ['projet' => $projet]));
    }

    /** Route partielle du cadre Turbo `historique-lot` : l'historique du lot choisi, sans le reste de la page. */
    #[Route('/projets/{id}/historique', name: 'projet_historique', methods: ['GET'])]
    public function historique(string $id, Request $requete): Response
    {
        $projet = $this->projet($id);
        $lots = ($this->lots)($projet->id);
        $lot = $this->lotChoisi($lots, $requete->query->getString('lot'));

        return new Response($this->twig->render('projets/_historique.html.twig', [
            'projet' => $projet,
            'lots' => $lots,
            'lotHistorique' => $lot,
            'lignes' => LignesHistorique::depuis(($this->historique)($lot->id)),
        ]));
    }

    /** @param list<LotResume> $lots */
    private function lotChoisi(array $lots, string $id): LotResume
    {
        // Sans `lot`, le premier lot : c'est celui que la fiche et la saisie montrent d'abord (l'adresse seule ne doit pas répondre 404).
        if ('' === $id && [] !== $lots) {
            return $lots[0];
        }
        foreach ($lots as $lot) {
            if ($lot->id === $id) {
                return $lot;
            }
        }

        throw new NotFoundHttpException('Ce lot n\'appartient pas à ce projet.');
    }

    private function projet(string $id): ProjetConsomme
    {
        try {
            $projet = ($this->voir)($id);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerVoirOuIgnorer($projet);

        return $projet;
    }
}
