<?php

declare(strict_types=1);

// Story: US-060

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Risques\CloreRisque;
use App\Projet\Application\Risques\CloreRisqueHandler;
use App\Projet\Application\Risques\DeclarerRisque;
use App\Projet\Application\Risques\DeclarerRisqueHandler;
use App\Projet\Application\Risques\ListerRisquesHandler;
use App\Projet\Application\Risques\ModifierRisque;
use App\Projet\Application\Risques\ModifierRisqueHandler;
use App\Projet\Application\Risques\RisquesDuProjet;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\RisqueInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Carte « Risques majeurs » de la fiche projet : déclaration, modification et clôture d'un risque, mêmes handlers et mêmes droits
 * (PROJET_GERER_RISQUES pour agir, PROJET_VOIR pour lire) que l'API. Le projet n'est pas écrivable ; le risque à modifier ou à clore est
 * un argument libre que le handler vérifie contre le projet (un risque d'un autre projet est inconnu).
 */
#[AsLiveComponent('DeclarationRisque', template: 'components/DeclarationRisque.html.twig')]
final class DeclarationRisque
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    #[LiveProp(writable: true)]
    public string $libelle = '';

    #[LiveProp(writable: true)]
    public string $gravite = '';

    #[LiveProp(writable: true)]
    public string $action = '';

    #[LiveProp(writable: true)]
    public string $responsable = '';

    #[LiveProp(writable: true)]
    public string $echeance = '';

    /** Le formulaire est affiché (ajout ou modification). */
    #[LiveProp]
    public bool $ouvert = false;

    /** Risque en cours de modification ; vide pour un ajout. */
    #[LiveProp]
    public string $enEdition = '';

    /** Risque dont la clôture attend la confirmation (« Clore » ou « Garder »). */
    #[LiveProp]
    public string $aClore = '';

    /** @var array<string, string> message par champ, posé par la dernière action */
    public array $erreurs = [];

    public string $confirmation = '';

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly VoirProjetHandler $voir,
        private readonly ListerRisquesHandler $lecture,
        private readonly DeclarerRisqueHandler $declaration,
        private readonly ModifierRisqueHandler $modification,
        private readonly CloreRisqueHandler $cloture,
    ) {}

    /** Le droit se vérifie avant le rendu : une 404 levée dans Twig deviendrait une 500 (l'exception y est enveloppée). */
    #[PostHydrate]
    public function verifierLeDroit(): void
    {
        $this->droit->exigerVoirOuIgnorer($this->projet());
    }

    #[LiveAction]
    public function ouvrir(): void
    {
        $this->droit->exigerGererRisques($this->projet());
        $this->vider();
        $this->ouvert = true;
    }

    #[LiveAction]
    public function annuler(): void
    {
        $this->vider();
    }

    #[LiveAction]
    public function modifier(#[LiveArg] string $risque): void
    {
        $this->droit->exigerGererRisques($this->projet());
        foreach ($this->risques()->risques as $suivi) {
            if ($suivi->risque->id !== $risque) {
                continue;
            }
            $this->vider();
            [$this->libelle, $this->gravite, $this->action, $this->responsable] = [$suivi->risque->libelle, $suivi->risque->gravite->value, $suivi->risque->action, $suivi->risque->responsable];
            $this->echeance = $suivi->risque->echeance->format('d/m/Y');
            $this->enEdition = $risque;
            $this->ouvert = true;

            return;
        }
        throw new NotFoundHttpException(RisqueInconnu::pourId($risque)->getMessage());
    }

    /** Enregistre le formulaire : un ajout, ou la modification du risque ouvert en édition. */
    #[LiveAction]
    public function declarer(): void
    {
        $this->droit->exigerGererRisques($this->projet());
        $this->erreurs = [];
        try {
            '' === $this->enEdition ? $this->ajouter() : $this->enregistrerModification();
        } catch (ChampsInvalides $erreur) {
            $this->erreurs = $erreur->erreurs;
            $this->ouvert = true;

            return;
        } catch (RisqueInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->confirmation = '' === $this->enEdition ? 'Le risque est déclaré : il apparaît dans la carte avec son action et son échéance.' : 'Le risque est modifié.';
        $this->vider();
    }

    #[LiveAction]
    public function demanderCloture(#[LiveArg] string $risque): void
    {
        $this->droit->exigerGererRisques($this->projet());
        $this->aClore = $risque;
    }

    #[LiveAction]
    public function garder(): void
    {
        $this->aClore = '';
    }

    #[LiveAction]
    public function clore(): void
    {
        $this->droit->exigerGererRisques($this->projet());
        try {
            ($this->cloture)(new CloreRisque($this->projetId, $this->aClore));
        } catch (RisqueInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } finally {
            $this->aClore = '';
        }
        $this->confirmation = 'Le risque est clos : il sort de la carte et ne compte plus parmi les trois.';
    }

    public function risques(): RisquesDuProjet
    {
        $this->droit->exigerVoirOuIgnorer($this->projet());

        return ($this->lecture)($this->projetId);
    }

    public function peutGerer(): bool
    {
        return $this->droit->peutGererRisques($this->projet());
    }

    private function ajouter(): void
    {
        ($this->declaration)(new DeclarerRisque($this->projetId, $this->libelle, $this->gravite, $this->action, $this->responsable, $this->echeance, $this->auteur->code()));
    }

    private function enregistrerModification(): void
    {
        ($this->modification)(new ModifierRisque($this->projetId, $this->enEdition, $this->libelle, $this->gravite, $this->action, $this->responsable, $this->echeance));
    }

    /** Le formulaire revient à l'état fermé ; les messages du dernier envoi sont conservés par l'appelant. */
    private function vider(): void
    {
        $this->libelle = $this->gravite = $this->action = $this->responsable = $this->echeance = $this->enEdition = '';
        $this->ouvert = false;
    }

    private function projet(): ProjetConsomme
    {
        try {
            return ($this->voir)($this->projetId);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}
