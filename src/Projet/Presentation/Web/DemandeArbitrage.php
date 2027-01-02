<?php

declare(strict_types=1);

// Story: US-015

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Arbitrage\ArbitragesDuProjetHandler;
use App\Projet\Application\Arbitrage\ArbitrageVue;
use App\Projet\Application\Arbitrage\ConsulterArbitrageHandler;
use App\Projet\Application\Arbitrage\DemanderArbitrage;
use App\Projet\Application\Arbitrage\DemanderArbitrageHandler;
use App\Projet\Application\Arbitrage\RetirerArbitrage;
use App\Projet\Application\Arbitrage\RetirerArbitrageHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ArbitrageDejaTranche;
use App\Projet\Domain\ArbitrageInconnu;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Demande d'arbitrage au directeur et demandes du projet sur la fiche. Mêmes handlers et mêmes droits (ProjetVoter) que l'API ;
 * le projet est une propriété non écrivable, la demande à retirer est un argument libre : elle est donc vérifiée contre le projet.
 */
#[AsLiveComponent('DemandeArbitrage', template: 'components/DemandeArbitrage.html.twig')]
final class DemandeArbitrage
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    #[LiveProp(writable: true)]
    public string $cause = '';

    #[LiveProp(writable: true)]
    public string $optionA = '';

    #[LiveProp(writable: true)]
    public string $optionB = '';

    #[LiveProp(writable: true)]
    public string $echeance = '';

    /** @var array<string, string> message par champ, posé par la dernière action */
    public array $erreurs = [];

    public string $confirmation = '';

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly VoirProjetHandler $voir,
        private readonly ArbitragesDuProjetHandler $lister,
        private readonly DemanderArbitrageHandler $demande,
        private readonly ConsulterArbitrageHandler $consultation,
        private readonly RetirerArbitrageHandler $retrait,
    ) {}

    #[LiveAction]
    public function envoyer(): void
    {
        $this->droit->exigerDemanderArbitrage($this->projet());
        try {
            ($this->demande)(new DemanderArbitrage($this->projetId, $this->cause, [$this->optionA, $this->optionB], $this->echeance, $this->auteur->code()));
        } catch (ChampsInvalides $erreur) {
            $this->erreurs = $erreur->erreurs;

            return;
        }
        $this->cause = $this->optionA = $this->optionB = $this->echeance = '';
        $this->confirmation = 'La demande est envoyée : le directeur la voit sur son accueil.';
    }

    #[LiveAction]
    public function retirer(#[LiveArg] string $arbitrage): void
    {
        $this->droit->exigerDemanderArbitrage($this->projet());
        try {
            $this->verifierDuProjet($arbitrage);
            ($this->retrait)(new RetirerArbitrage($arbitrage));
        } catch (ArbitrageDejaTranche $erreur) {
            $this->erreurs['retrait'] = $erreur->getMessage();

            return;
        }
        $this->confirmation = 'La demande est retirée.';
    }

    /** @return list<ArbitrageVue> */
    public function arbitrages(): array
    {
        $this->droit->exigerVoirOuIgnorer($this->projet());

        return ($this->lister)($this->projetId);
    }

    public function peutDemander(): bool
    {
        return $this->droit->peutDemanderArbitrage($this->projet());
    }

    private function verifierDuProjet(string $id): void
    {
        try {
            ($this->consultation)($id)->projetId === $this->projetId || throw ArbitrageInconnu::pourId($id);
        } catch (ArbitrageInconnu $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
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
