<?php

declare(strict_types=1);

// Story: US-061

namespace App\Projet\Application\Staffing;

use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\ChiffresProjet;
use App\Projet\Domain\Centiemes;
use App\Projet\Domain\EcartStaffing;
use App\Projet\Domain\FinResultante;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\SemaineAffectee;
use App\Projet\Domain\StaffingLecture;
use App\Shared\Domain\Horloge;

/**
 * Confronte les jours affectés (fermes et provisoires) du projet, lus sur 26 semaines à partir du lundi courant en une seule requête,
 * au reste à faire courant de la fiche projet. Le droit PROJET_VOIR est exigé par l'appelant.
 * Formules : EcartStaffing et FinResultante (ADR-012, règle de l'US-061).
 */
final readonly class ConfronterStaffingHandler
{
    public const int SEMAINES = 26;

    public function __construct(private StaffingLecture $lecture, private ChiffresProjet $chiffres, private Horloge $horloge) {}

    public function __invoke(string $projetId): ConfrontationStaffing
    {
        $debut = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'))->modify('monday this week');
        $finHorizon = $debut->modify(\sprintf('+%d weeks', self::SEMAINES - 1));
        $reste = $this->chiffres->duProjet($projetId)->resteAFaire;
        if (null === $reste) {
            return new ConfrontationStaffing($debut, $finHorizon, null, null, null, null);
        }
        $semaines = $this->semaines($this->lecture->affectations($projetId, $debut, $finHorizon));
        $resteCentiemes = Centiemes::depuis($reste);
        $fin = FinResultante::calculer($resteCentiemes, $semaines);
        $contrat = $this->lecture->finPrevue($projetId);

        return new ConfrontationStaffing($debut, $finHorizon, EcartStaffing::calculer($resteCentiemes, $semaines), $fin, $contrat, null === $contrat ? null : $fin->ecartEnSemainesAvec($contrat));
    }

    /**
     * @param list<AffectationSemaine> $affectations
     *
     * @return list<SemaineAffectee>
     */
    private function semaines(array $affectations): array
    {
        $parSemaine = [];
        foreach ($affectations as $a) {
            $cle = $a->semaine->format('Y-m-d');
            $cumul = $parSemaine[$cle] ?? [$a->semaine, 0, 0];
            NatureAffectation::Ferme === $a->nature ? $cumul[1] += Centiemes::depuis($a->jours) : $cumul[2] += Centiemes::depuis($a->jours);
            $parSemaine[$cle] = $cumul;
        }

        return array_values(array_map(static fn(array $c): SemaineAffectee => new SemaineAffectee($c[0], $c[1], $c[2]), $parSemaine));
    }
}
