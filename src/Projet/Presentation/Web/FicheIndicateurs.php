<?php

declare(strict_types=1);

// Story: US-032, US-033

namespace App\Projet\Presentation\Web;

use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Presentation\DroitProjets;
use App\Statistiques\Application\IndicateursProjet;
use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Domain\ProjetIntrouvable;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveListener;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

/**
 * Cartes KPI et calcul de la marge de la fiche : mêmes handlers et mêmes droits que l'API. Un Live Component pour que
 * la saisie du reste à faire puisse les rafraîchir sans recharger la page ; le droit est revérifié à chaque rendu.
 */
#[AsLiveComponent('FicheIndicateurs', template: 'components/FicheIndicateurs.html.twig')]
final class FicheIndicateurs
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $projetId = '';

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly VoirProjetHandler $voir,
        private readonly IndicateursProjetHandler $indicateurs,
    ) {}

    /** L'événement émis par la saisie du reste à faire : le rendu qui suit relit les indicateurs, rien d'autre à faire. */
    #[LiveListener('resteAFaireEnregistre')]
    public function rafraichir(): void {}

    public function indicateurs(): IndicateursProjet
    {
        try {
            $this->droit->exigerVoir(($this->voir)($this->projetId));

            return ($this->indicateurs)($this->projetId);
        } catch (ProjetInconnu|ProjetIntrouvable $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}
