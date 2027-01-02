<?php

declare(strict_types=1);

// Story: US-032, US-033

namespace App\Projet\Presentation\Web;

use App\Projet\Application\Echeancier\Echeancier;
use App\Projet\Application\VoirProjet\VoirProjetHandler;
use App\Projet\Domain\Centiemes;
use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\ProjetInconnu;
use App\Projet\Domain\RegleDeriveBudget;
use App\Projet\Domain\SeuilsRepository;
use App\Projet\Presentation\DroitProjets;
use App\Projet\Presentation\EcheancierProjet;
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

    /** `kpis` : les quatre cartes (rafraîchies par la saisie du reste à faire) ; `marge` : calcul de la marge et détail des formules. */
    #[LiveProp]
    public string $partie = 'kpis';

    public function __construct(
        private readonly DroitProjets $droit,
        private readonly VoirProjetHandler $voir,
        private readonly IndicateursProjetHandler $indicateurs,
        private readonly EcheancierProjet $echeancier,
        private readonly SeuilsRepository $seuils,
    ) {}

    /** L'événement émis par la saisie du reste à faire : le rendu qui suit relit les indicateurs, rien d'autre à faire. */
    #[LiveListener('resteAFaireEnregistre')]
    public function rafraichir(): void {}

    /** Échéancier déjà masqué (US-008) quand la marge l'est : aucun euro ne sort pour « Facturé ». */
    public function echeancier(): Echeancier
    {
        return ($this->echeancier)(($this->voir)($this->projetId));
    }

    /** État du badge de la dérive : les seuils d'alerte de la règle « dérive du budget » (en base), pas des seuils propres à l'écran. */
    public function etatDerive(IndicateursProjet $indicateurs): string
    {
        $niveau = null === $indicateurs->derivePourcentage
            ? null
            : $this->seuils->alertes()->pour(RegleDeriveBudget::CODE)->niveau(Centiemes::depuis($indicateurs->derivePourcentage));

        return match ($niveau) {
            NiveauAlerte::Rouge => 'critique',
            NiveauAlerte::Orange => 'a_surveiller',
            null => 'sous_controle',
        };
    }

    public function indicateurs(): IndicateursProjet
    {
        try {
            $this->droit->exigerVoirOuIgnorer(($this->voir)($this->projetId));

            return ($this->indicateurs)($this->projetId);
        } catch (ProjetInconnu|ProjetIntrouvable $erreur) {
            throw new NotFoundHttpException($erreur->getMessage(), $erreur);
        }
    }
}
