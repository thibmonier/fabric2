<?php

declare(strict_types=1);

// Story: US-047

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Besoin\BesoinsDuProjet;
use App\Projet\Application\Besoin\BesoinsDuProjetHandler;
use App\Projet\Application\Besoin\DeclarerBesoin;
use App\Projet\Application\Besoin\DeclarerBesoinHandler;
use App\Projet\Application\Besoin\SupprimerBesoin;
use App\Projet\Application\Besoin\SupprimerBesoinHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\BesoinInconnu;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use App\Statistiques\Domain\RessourcesLecture;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Déclaration d'un besoin de staffing et besoins déclarés du projet, sur l'écran Staffing du projet. Mêmes handlers et mêmes droits
 * (ProjetVoter) que l'API ; le projet n'est pas écrivable, le besoin à supprimer est un argument libre : le handler le vérifie contre le projet.
 */
#[AsLiveComponent('DeclarationBesoin', template: 'components/DeclarationBesoin.html.twig')]
final class DeclarationBesoin
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    #[LiveProp(writable: true)]
    public string $profil = '';

    #[LiveProp(writable: true)]
    public string $jours = '';

    #[LiveProp(writable: true)]
    public string $du = '';

    #[LiveProp(writable: true)]
    public string $au = '';

    #[LiveProp(writable: true)]
    public string $certitude = '';

    /** Besoin dont la suppression attend la confirmation (« Supprimer » ou « Garder »). */
    #[LiveProp]
    public string $aSupprimer = '';

    /** @var array<string, string> message par champ, posé par la dernière action */
    public array $erreurs = [];

    public string $confirmation = '';

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly VoirProjetHandler $voir,
        private readonly DeclarerBesoinHandler $declaration,
        private readonly SupprimerBesoinHandler $suppression,
        private readonly BesoinsDuProjetHandler $lecture,
        private readonly RessourcesLecture $ressources,
    ) {}

    #[LiveAction]
    public function declarer(): void
    {
        $this->droit->exigerDeclarerBesoin($this->projet());
        try {
            ($this->declaration)(new DeclarerBesoin($this->projetId, $this->profil, $this->jours, $this->du, $this->au, $this->certitude, $this->auteur->code()));
        } catch (ChampsInvalides $erreur) {
            $this->erreurs = $erreur->erreurs;

            return;
        }
        $this->profil = $this->jours = $this->du = $this->au = $this->certitude = '';
        $this->confirmation = 'Le besoin est déclaré : il apparaît dans le besoin non couvert du projet et sur l\'écran du directeur.';
    }

    #[LiveAction]
    public function demanderSuppression(#[LiveArg] string $besoin): void
    {
        $this->droit->exigerDeclarerBesoin($this->projet());
        $this->aSupprimer = $besoin;
    }

    #[LiveAction]
    public function garder(): void
    {
        $this->aSupprimer = '';
    }

    #[LiveAction]
    public function supprimer(): void
    {
        $this->droit->exigerDeclarerBesoin($this->projet());
        try {
            ($this->suppression)(new SupprimerBesoin($this->projetId, $this->aSupprimer));
        } catch (BesoinInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        } finally {
            $this->aSupprimer = '';
        }
        $this->confirmation = 'Le besoin est supprimé : il quitte le staffing du projet.';
    }

    public function besoins(): BesoinsDuProjet
    {
        $this->droit->exigerVoirOuIgnorer($this->projet());

        return ($this->lecture)($this->projetId);
    }

    public function peutDeclarer(): bool
    {
        return $this->droit->peutDeclarerBesoin($this->projet());
    }

    /** @return list<string> codes des profils connus, pour la liste de choix */
    public function profils(): array
    {
        return $this->ressources->profils();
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
