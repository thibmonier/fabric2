<?php

declare(strict_types=1);

// Story: US-010

namespace App\Projet\Application\Staffing;

use App\Projet\Application\Echeancier\Cents;
use App\Projet\Domain\AbsenceSemaine;
use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\StaffingLecture;
use App\Shared\Domain\Horloge;

/**
 * Staffing prévu sur N semaines (8 par défaut) à partir du lundi de la semaine courante. Le droit PROJET_VOIR est exigé par l'appelant.
 * Pas de comparaison au besoin ni au reste à faire : seuls les jours affectés sont connus (réponse par défaut du sprint 4).
 */
final readonly class ConsulterStaffingHandler
{
    public const int SEMAINES = 8;
    private const int SEMAINES_MAX = 12;
    private const string SANS_PROFIL = 'Sans profil';

    public function __construct(private StaffingLecture $lecture, private Horloge $horloge) {}

    /** @throws \InvalidArgumentException hors de 1 à 12 semaines */
    public function __invoke(string $projetId, int $semaines = self::SEMAINES): Staffing
    {
        if ($semaines < 1 || $semaines > self::SEMAINES_MAX) {
            throw new \InvalidArgumentException(\sprintf('Le nombre de semaines doit être compris entre 1 et %d.', self::SEMAINES_MAX));
        }
        $lundis = $this->lundis($semaines);
        $debut = $lundis[0];
        $fin = $lundis[$semaines - 1];

        $affectations = $this->lecture->affectations($projetId, $debut, $fin);
        $absences = $this->lecture->absences(array_values(array_unique(array_map(static fn(AffectationSemaine $a): string => $a->collaborateurId, $affectations))), $debut, $fin);

        return new Staffing(
            $debut,
            $fin,
            array_map(fn(\DateTimeImmutable $lundi): SemaineStaffing => $this->semaine($lundi, $affectations), $lundis),
            $this->personnes($affectations, $absences, $lundis),
            $this->profils($affectations, $lundis),
        );
    }

    /** @return non-empty-list<\DateTimeImmutable> */
    private function lundis(int $semaines): array
    {
        $aujourdhui = new \DateTimeImmutable($this->horloge->maintenant()->setTimezone(new \DateTimeZone('Europe/Paris'))->format('Y-m-d'));
        $premier = $aujourdhui->modify('monday this week');

        return array_map(static fn(int $rang): \DateTimeImmutable => $premier->modify(\sprintf('+%d weeks', $rang)), range(0, $semaines - 1));
    }

    /** @param list<AffectationSemaine> $affectations */
    private function semaine(\DateTimeImmutable $lundi, array $affectations): SemaineStaffing
    {
        $cellule = self::cellule(array_filter($affectations, static fn(AffectationSemaine $a): bool => $a->semaine == $lundi), []);

        return new SemaineStaffing($lundi, (int) $lundi->format('W'), $cellule->ferme, $cellule->provisoire);
    }

    /**
     * @param list<AffectationSemaine>  $affectations
     * @param list<AbsenceSemaine>      $absences
     * @param list<\DateTimeImmutable>  $lundis
     *
     * @return list<PersonneStaffing>
     */
    private function personnes(array $affectations, array $absences, array $lundis): array
    {
        $parPersonne = [];
        foreach ($affectations as $affectation) {
            $parPersonne[$affectation->collaborateurId][] = $affectation;
        }
        $personnes = [];
        foreach ($parPersonne as $collaborateurId => $siennes) {
            $cellules = array_map(static fn(\DateTimeImmutable $lundi): CelluleStaffing => self::cellule(
                array_filter($siennes, static fn(AffectationSemaine $a): bool => $a->semaine == $lundi),
                array_filter($absences, static fn(AbsenceSemaine $a): bool => (string) $collaborateurId === $a->collaborateurId && $a->semaine == $lundi),
            ), $lundis);
            $personnes[] = new PersonneStaffing($siennes[0]->nom, $siennes[0]->profil, $cellules, Cents::somme(array_values(array_map(static fn(AffectationSemaine $a): string => $a->jours, $siennes))));
        }
        usort($personnes, static fn(PersonneStaffing $a, PersonneStaffing $b): int => $a->nom <=> $b->nom);

        return $personnes;
    }

    /**
     * @param list<AffectationSemaine> $affectations
     * @param list<\DateTimeImmutable> $lundis
     *
     * @return list<ProfilStaffing>
     */
    private function profils(array $affectations, array $lundis): array
    {
        $parProfil = [];
        foreach ($affectations as $affectation) {
            $parProfil[$affectation->profil ?? self::SANS_PROFIL][] = $affectation;
        }
        uksort($parProfil, static fn(string $a, string $b): int => [self::SANS_PROFIL === $a, $a] <=> [self::SANS_PROFIL === $b, $b]);

        $profils = [];
        foreach ($parProfil as $profil => $siennes) {
            $cellules = array_map(static fn(\DateTimeImmutable $lundi): CelluleStaffing => self::cellule(array_filter($siennes, static fn(AffectationSemaine $a): bool => $a->semaine == $lundi), []), $lundis);
            $profils[] = new ProfilStaffing((string) $profil, $cellules, Cents::somme(array_values(array_map(static fn(AffectationSemaine $a): string => $a->jours, $siennes))));
        }

        return $profils;
    }

    /**
     * @param iterable<AffectationSemaine> $affectations d'une seule semaine
     * @param iterable<AbsenceSemaine>     $absences     de la même semaine
     */
    private static function cellule(iterable $affectations, iterable $absences): CelluleStaffing
    {
        $jours = [NatureAffectation::Ferme->value => [], NatureAffectation::Provisoire->value => []];
        foreach ($affectations as $affectation) {
            $jours[$affectation->nature->value][] = $affectation->jours;
        }
        $absents = [];
        foreach ($absences as $absence) {
            $absents[] = $absence->jours;
        }

        return new CelluleStaffing(Cents::somme($jours['ferme']), Cents::somme($jours['provisoire']), Cents::somme($absents));
    }
}
