<?php

declare(strict_types=1);

// Story: US-040, US-061, US-062

namespace App\Projet\Presentation\Web;

use App\Projet\Application\ResteAFaire\HistoriqueResteAFaireHandler;
use App\Projet\Application\ResteAFaire\LignesHistorique;
use App\Projet\Application\ResteAFaire\LotsDuProjetHandler;
use App\Projet\Application\SanteProjet\SanteDuProjetHandler;
use App\Projet\Application\Staffing\ConfronterStaffingHandler;
use App\Projet\Application\Staffing\ConsulterStaffingHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use App\Projet\Presentation\EcheancierProjet;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * Les six sous-écrans de la fiche projet : mêmes handlers et même droit (ProjetVoter) que la fiche et l'API, 403 hors périmètre,
 * 404 pour un projet inconnu. Les actions (saisie, notes, arbitrage) restent des composants qui revérifient leurs droits.
 */
#[AsController]
final readonly class SousEcransProjetController
{
    public function __construct(
        private Environment $twig,
        private DroitProjets $droit,
        private VoirProjetHandler $voir,
        private SanteDuProjetHandler $sante,
        private LotsDuProjetHandler $lots,
        private HistoriqueResteAFaireHandler $historique,
        private EcheancierProjet $echeancier,
        private ConsulterStaffingHandler $staffing,
        private ConfronterStaffingHandler $confrontation,
    ) {}

    #[Route('/projets/{id}/reste-a-faire', name: 'projet_reste_a_faire', methods: ['GET'])]
    public function resteAFaire(string $id): Response
    {
        $projet = $this->projet($id);
        $lots = ($this->lots)($projet->id);

        return $this->rendre('reste_a_faire', 'Reste à faire', $projet, [
            'lots' => $lots,
            'lotHistorique' => $lots[0] ?? null,
            'lignes' => [] === $lots ? [] : LignesHistorique::depuis(($this->historique)($lots[0]->id)),
        ]);
    }

    #[Route('/projets/{id}/notes', name: 'projet_notes', methods: ['GET'])]
    public function notes(string $id): Response
    {
        return $this->rendre('notes', 'Notes et décisions', $this->projet($id));
    }

    #[Route('/projets/{id}/echeancier', name: 'projet_echeancier', methods: ['GET'])]
    public function echeancier(string $id): Response
    {
        $projet = $this->projet($id);

        return $this->rendre('echeancier', 'Échéancier', $projet, ['echeancier' => ($this->echeancier)($projet)]);
    }

    #[Route('/projets/{id}/staffing', name: 'projet_staffing', methods: ['GET'])]
    public function staffing(string $id): Response
    {
        $projet = $this->projet($id);

        return $this->rendre('staffing', 'Staffing', $projet, ['staffing' => ($this->staffing)($projet->id), 'confrontation' => ($this->confrontation)($projet->id)]);
    }

    /** Détail des temps (US-062) : le composant lit le découpage et la période dans l'adresse et revérifie le droit à chaque rendu. */
    #[Route('/projets/{id}/temps', name: 'projet_temps', methods: ['GET'])]
    public function temps(string $id): Response
    {
        return $this->rendre('temps', 'Temps', $this->projet($id, true));
    }

    #[Route('/projets/{id}/arbitrage', name: 'projet_arbitrage', methods: ['GET'])]
    public function arbitrage(string $id): Response
    {
        return $this->rendre('arbitrage', 'Demande d\'arbitrage', $this->projet($id));
    }

    /** @param array<string, mixed> $donnees */
    private function rendre(string $gabarit, string $titre, ProjetConsomme $projet, array $donnees = []): Response
    {
        return new Response($this->twig->render('projets/' . $gabarit . '.html.twig', $donnees + [
            'projet' => $projet,
            'titre' => $titre,
            'sante' => ($this->sante)($projet->id),
        ]));
    }

    /** @param bool $introuvableHorsPerimetre 404 plutôt que 403 hors périmètre (ressource désignée par son identifiant, audit sécurité du sprint 8) ; les autres sous-écrans gardent le 403 historique */
    private function projet(string $id, bool $introuvableHorsPerimetre = false): ProjetConsomme
    {
        try {
            $projet = ($this->voir)($id);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $introuvableHorsPerimetre ? $this->droit->exigerVoirOuIgnorer($projet) : $this->droit->exigerVoir($projet);

        return $projet;
    }
}
