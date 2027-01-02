<?php

declare(strict_types=1);

// Story: US-061

namespace App\Projet\Application\Staffing;

use App\Projet\Domain\Centiemes;
use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\ConfrontationParProfil;
use App\Projet\Domain\EcartStaffing;
use App\Projet\Domain\FinResultante;
use App\Projet\Domain\ResteAFaireParProfil;
use App\Projet\Domain\ResteAFaireRepository;
use App\Projet\Domain\SemaineAffectee;
use App\Projet\Domain\StaffingLecture;
use App\Shared\Domain\Horloge;

/**
 * Confronte les jours affectés (fermes et provisoires) du projet, lus sur 26 semaines à partir du lundi courant en une seule requête,
 * au reste à faire courant de la fiche projet, puis profil par profil (ADR-014). Deux lectures : affectations (profil compris) et dernières saisies par (lot, profil). Le droit PROJET_VOIR est exigé par l'appelant.
 * Formules : EcartStaffing et FinResultante (ADR-012, règle de l'US-061).
 */
final readonly class ConfronterStaffingHandler
{
    public const int SEMAINES = 26;

    public function __construct(private StaffingLecture $lecture, private ChiffresProjet $chiffres, private ResteAFaireRepository $saisies, private Horloge $horloge) {}

    public function __invoke(string $projetId): ConfrontationStaffing
    {
        $debut = $this->horloge->aujourdhui()->modify('monday this week');
        $finHorizon = $debut->modify(\sprintf('+%d weeks', self::SEMAINES - 1));
        $affectations = $this->lecture->affectations($projetId, $debut, $finHorizon);
        $parProfil = ConfrontationParProfil::calculer(ResteAFaireParProfil::depuis($this->saisies->dernieresDuProjet($projetId)), $affectations);
        $reste = $this->chiffres->duProjet($projetId)->resteAFaire;
        if (null === $reste) {
            return new ConfrontationStaffing($debut, $finHorizon, null, null, null, null, $parProfil);
        }
        $semaines = SemaineAffectee::depuis($affectations);
        $resteCentiemes = Centiemes::depuis($reste);
        $fin = FinResultante::calculer($resteCentiemes, $semaines);
        $contrat = $this->lecture->finPrevue($projetId);

        return new ConfrontationStaffing($debut, $finHorizon, EcartStaffing::calculer($resteCentiemes, $semaines), $fin, $contrat, null === $contrat ? null : $fin->ecartEnSemainesAvec($contrat), $parProfil);
    }
}
