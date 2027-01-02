<?php

declare(strict_types=1);

// Story: US-014

namespace App\Projet\Presentation\Web;

use App\Projet\Application\AjouterNote\AjouterNote;
use App\Projet\Application\AjouterNote\AjouterNoteHandler;
use App\Projet\Application\FilNotes\FilDesNotes;
use App\Projet\Application\FilNotes\FilNotes as RequeteFil;
use App\Projet\Application\FilNotes\FilNotesHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\Note;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\TypeNote;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Fil de notes de la fiche projet : saisie, recherche et filtre par type, sans rechargement. Mêmes handlers et mêmes droits
 * (ProjetVoter) que l'API ; le projet est une propriété non écrivable (somme de contrôle du composant) et chaque rendu ou
 * action revérifie les droits. Le contenu des notes n'est jamais journalisé.
 */
#[AsLiveComponent('FilNotes', template: 'components/FilNotes.html.twig')]
final class FilNotes
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    #[LiveProp(writable: true)]
    public string $q = '';

    /** Filtre du fil : vide (tout) ou une valeur de TypeNote. */
    #[LiveProp(writable: true)]
    public string $filtre = '';

    #[LiveProp(writable: true)]
    public string $nouveauType = 'note';

    #[LiveProp(writable: true)]
    public string $contenu = '';

    #[LiveProp(writable: true)]
    public string $responsable = '';

    #[LiveProp(writable: true)]
    public string $echeance = '';

    /** @var array<string, string> message par champ, posé par la dernière action */
    public array $erreurs = [];

    public ?Note $publiee = null;

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly VoirProjetHandler $voir,
        private readonly FilNotesHandler $fil,
        private readonly AjouterNoteHandler $ajouter,
    ) {}

    #[LiveAction]
    public function publier(): void
    {
        $this->droit->exigerNoter($this->projet());
        try {
            $this->publiee = ($this->ajouter)(new AjouterNote($this->projetId, $this->nouveauType, $this->contenu, $this->auteur->code(), $this->responsable, $this->echeance));
        } catch (ChampsInvalides $erreur) {
            $this->erreurs = $erreur->erreurs;

            return;
        }
        $this->nouveauType = TypeNote::Note->value;
        $this->contenu = $this->responsable = $this->echeance = '';
    }

    public function notes(): FilDesNotes
    {
        $this->droit->exigerVoirOuIgnorer($this->projet());
        try {
            return ($this->fil)(new RequeteFil($this->projetId, $this->q, $this->filtre));
        } catch (ChampsInvalides) {
            // Un filtre forgé n'est pas une erreur de saisie : on montre le fil entier.
            return ($this->fil)(new RequeteFil($this->projetId, $this->q));
        }
    }

    public function peutNoter(): bool
    {
        return $this->droit->peutNoter($this->projet());
    }

    /**
     * Les personnes à qui confier une action : le chef de projet et la personne connectée.
     * shortcut: pas de liste complète des profils (le module Projet ne lit pas Acces), à étendre avec un port d'annuaire quand le staffing existera.
     *
     * @return list<string> codes
     */
    public function responsables(): array
    {
        return array_values(array_unique([$this->projet()->chefProjetCode(), $this->auteur->code()]));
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
