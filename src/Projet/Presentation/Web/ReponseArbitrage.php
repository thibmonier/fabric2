<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Arbitrage\ConsulterArbitrageHandler;
use App\Projet\Application\Arbitrage\RepondreArbitrage;
use App\Projet\Application\Arbitrage\RepondreArbitrageHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\Arbitrage;
use App\Projet\Domain\ArbitrageDejaTranche;
use App\Projet\Domain\ArbitrageInconnu;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use App\Shared\Domain\Horloge;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Une demande ouverte sur l'accueil du directeur et son formulaire de réponse (option retenue, commentaire). Mêmes handlers et mêmes
 * droits que l'API : le directeur seul répond (403 sinon, à chaque rendu comme à chaque action).
 */
#[AsLiveComponent('ReponseArbitrage', template: 'components/ReponseArbitrage.html.twig')]
final class ReponseArbitrage
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $arbitrageId = '';

    /** Le formulaire est déplié (la demande la plus proche l'est d'office ; « Répondre » déplie les autres). */
    #[LiveProp(writable: true)]
    public bool $ouvert = false;

    /** Rang (à partir de 1) de l'option cochée, vide tant que rien n'est coché. */
    #[LiveProp(writable: true)]
    public string $option = '';

    #[LiveProp(writable: true)]
    public string $commentaire = '';

    /** @var array<string, string> */
    public array $erreurs = [];

    public ?Arbitrage $enregistree = null;

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly ConsulterArbitrageHandler $consulter,
        private readonly VoirProjetHandler $voir,
        private readonly RepondreArbitrageHandler $repondre,
        private readonly Horloge $horloge,
    ) {}

    #[LiveAction]
    public function repondre(): void
    {
        $this->arbitrage(); // le droit est exigé à chaque rendu comme à chaque action
        if (1 !== preg_match('/^\d+$/', $this->option)) {
            $this->erreurs['option'] = 'Choisissez l\'option retenue pour enregistrer la réponse.';

            return;
        }
        try {
            $this->enregistree = ($this->repondre)(new RepondreArbitrage($this->arbitrageId, (int) $this->option, $this->commentaire, $this->auteur->code()));
        } catch (ChampsInvalides $erreur) {
            $this->erreurs = $erreur->erreurs;
        } catch (ArbitrageDejaTranche $erreur) {
            $this->erreurs['option'] = $erreur->getMessage();
        }
    }

    #[LiveAction]
    public function deplier(): void
    {
        $this->arbitrage();
        $this->ouvert = true;
    }

    public function arbitrage(): Arbitrage
    {
        try {
            $arbitrage = ($this->consulter)($this->arbitrageId);
        } catch (ArbitrageInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
        $this->droit->exigerRepondreArbitrage($this->projet($arbitrage));

        return $arbitrage;
    }

    public function projet(?Arbitrage $arbitrage = null): ProjetConsomme
    {
        try {
            return ($this->voir)(($arbitrage ?? $this->arbitrage())->projetId);
        } catch (ProjetInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }

    public function enRetard(): bool
    {
        return $this->arbitrage()->enRetard($this->horloge->maintenant());
    }
}
