<?php

declare(strict_types=1);

// Story: US-007, US-033

namespace App\Projet\Presentation\Web;

use App\Projet\Application\ResteAFaire\LotAvecSaisie;
use App\Projet\Application\ResteAFaire\LotsAvecDerniereSaisieHandler;
use App\Projet\Application\ResteAFaire\SaisirResteAFaire;
use App\Projet\Application\ResteAFaire\SaisirResteAFaireHandler;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireInvalide;
use App\Projet\Presentation\AuteurConnecte;
use App\Projet\Presentation\DroitProjets;
use App\Statistiques\Application\IndicateursProjetHandler;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\ComponentToolsTrait;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Saisie du reste à faire de tous les lots d'un projet dans un seul tableau. Mêmes handlers et mêmes droits que l'API ;
 * le projet est une propriété non écrivable (protégée par la somme de contrôle du composant), le lot d'une action est
 * un argument libre : il est donc vérifié contre les lots du projet, et chaque rendu ou action revérifie les droits.
 */
#[AsLiveComponent('SaisieResteAFaire', template: 'components/SaisieResteAFaire.html.twig')]
final class SaisieResteAFaire
{
    use ComponentToolsTrait;
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    /** @var array<string, string> nouvelle valeur tapée, par identifiant de lot */
    #[LiveProp(writable: true)]
    public array $valeurs = [];

    /** @var array<string, string> message par lot, posé par la dernière action */
    public array $erreurs = [];

    public ?ResteAFaire $enregistree = null;

    public string $libelleEnregistre = '';

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly AuteurConnecte $auteur,
        private readonly VoirProjetHandler $voir,
        private readonly LotsAvecDerniereSaisieHandler $lots,
        private readonly SaisirResteAFaireHandler $saisir,
        private readonly IndicateursProjetHandler $indicateurs,
    ) {}

    /** Au premier rendu, chaque champ propose la valeur enregistrée du lot : le bouton reste désactivé tant qu'elle ne change pas. */
    public function mount(string $projetId): void
    {
        $this->projetId = $projetId;
        foreach ($this->lots() as $ligne) {
            $this->valeurs[$ligne->lot->id] = $this->enregistre($ligne) ?? '';
        }
    }

    #[LiveAction]
    public function saisir(#[LiveArg] string $lot): void
    {
        $this->droit->exigerSaisirResteAFaire($this->projet());
        $ligne = $this->ligne($lot);
        $valeur = $this->valeurs[$lot] ?? '';
        if (!ValeurSaisie::differe($valeur, $this->enregistre($ligne))) {
            return;
        }
        try {
            $this->enregistree = ($this->saisir)(new SaisirResteAFaire($lot, $valeur, null, $this->auteur->code()));
        } catch (ResteAFaireInvalide $erreur) {
            $this->erreurs[$lot] = $erreur->getMessage();

            return;
        }
        $this->libelleEnregistre = $ligne->lot->libelle;
        $this->valeurs[$lot] = ValeurSaisie::enSaisie($this->enregistree->jours);
        $this->emit('resteAFaireEnregistre');
    }

    /** @return list<LigneSaisie> */
    public function lignes(): array
    {
        return array_map(function (LotAvecSaisie $ligne): LigneSaisie {
            $id = $ligne->lot->id;
            $enregistre = $this->enregistre($ligne);
            $valeur = $this->valeurs[$id] ?? '';

            return new LigneSaisie($id, $ligne->lot->libelle, $ligne->derniere, $enregistre, $valeur, ValeurSaisie::differe($valeur, $enregistre), $this->erreurs[$id] ?? null);
        }, $this->lots());
    }

    public function peutSaisir(): bool
    {
        return $this->droit->peutSaisirResteAFaire($this->projet());
    }

    /** Total retenu : le reste à faire que l'atterrissage utilise (une seule règle, celle des indicateurs). */
    public function totalRetenu(): ?string
    {
        return ($this->indicateurs)($this->projetId)->resteAFaireJours;
    }

    /** @return list<LotAvecSaisie> */
    private function lots(): array
    {
        $this->droit->exigerVoirOuIgnorer($this->projet());

        return ($this->lots)($this->projetId);
    }

    private function enregistre(LotAvecSaisie $ligne): ?string
    {
        return null === $ligne->derniere ? null : ValeurSaisie::enSaisie($ligne->derniere->jours);
    }

    private function ligne(string $lot): LotAvecSaisie
    {
        foreach ($this->lots() as $ligne) {
            if ($ligne->lot->id === $lot) {
                return $ligne;
            }
        }

        throw new NotFoundHttpException('Ce lot n\'appartient pas à ce projet.');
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
