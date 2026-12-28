<?php

declare(strict_types=1);

// Story: US-007

namespace App\Projet\Presentation\Web;

use App\Projet\Application\ResteAFaire\HistoriqueResteAFaireHandler;
use App\Projet\Application\ResteAFaire\ProjetDuLotHandler;
use App\Projet\Application\ResteAFaire\SaisirResteAFaire;
use App\Projet\Application\ResteAFaire\SaisirResteAFaireHandler;
use App\Projet\Domain\LotInconnu;
use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireInvalide;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Saisie du reste à faire d'un lot et son historique. Mêmes handlers et mêmes droits que l'API ; le lot est une propriété
 * non écrivable (protégée par la somme de contrôle du composant) et chaque rendu ou action revérifie les droits.
 */
#[AsLiveComponent('SaisieResteAFaire', template: 'components/SaisieResteAFaire.html.twig')]
final class SaisieResteAFaire
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $lotId = '';

    #[LiveProp]
    public string $libelle = '';

    #[LiveProp(writable: true)]
    public string $jours = '';

    #[LiveProp(writable: true)]
    public string $commentaire = '';

    /** @var array<string, string> message par champ, posé par la dernière action */
    public array $erreurs = [];

    public bool $enregistre = false;

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuthorizationCheckerInterface $autorisations,
        private readonly AuteurConnecte $auteur,
        private readonly ProjetDuLotHandler $projetDuLot,
        private readonly SaisirResteAFaireHandler $saisir,
        private readonly HistoriqueResteAFaireHandler $historique,
    ) {}

    #[LiveAction]
    public function saisir(): void
    {
        $this->droit->exigerSaisirResteAFaire($this->projet());
        try {
            ($this->saisir)(new SaisirResteAFaire($this->lotId, $this->jours, $this->commentaire, $this->auteur->code()));
        } catch (ResteAFaireInvalide $erreur) {
            $this->erreurs[$erreur->champ] = $erreur->getMessage();

            return;
        }
        [$this->jours, $this->commentaire, $this->enregistre] = ['', '', true];
    }

    /** @return list<ResteAFaire> la plus récente en premier */
    public function historique(): array
    {
        $this->droit->exigerVoir($this->projet());

        return ($this->historique)($this->lotId);
    }

    public function peutSaisir(): bool
    {
        return $this->autorisations->isGranted('PROJET_SAISIR_RESTE_A_FAIRE', $this->projet());
    }

    private function projet(): \App\Projet\Domain\ProjetConsomme
    {
        try {
            return ($this->projetDuLot)($this->lotId);
        } catch (LotInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}
