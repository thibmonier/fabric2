<?php

declare(strict_types=1);

// Story: US-046, US-051

namespace App\Statistiques\Application\ConsulterRessources;

use App\Shared\Domain\Horloge;
use App\Statistiques\Application\ActiviteQuatreSemaines\ConsulterActiviteHandler;
use App\Statistiques\Application\ChiffresBu\ChiffreBu;
use App\Statistiques\Application\ChiffresBu\ChiffresBuHandler;
use App\Statistiques\Application\ChiffresBu\Indicateurs\Tace;
use App\Statistiques\Domain\BesoinsLecture;
use App\Statistiques\Domain\FiltreAffectations;
use App\Statistiques\Domain\FiltreInconnu;
use App\Statistiques\Domain\LigneCouverture;
use App\Statistiques\Domain\OccupationPersonneSemaine;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\RessourcesLecture;
use App\Statistiques\Domain\SeuilsOccupation;
use App\Statistiques\Domain\SeuilsOccupationRepository;
use App\Statistiques\Domain\StatutOccupation;

/**
 * Ressources des prochaines semaines (ADR-012) : l'horizon et le profil sont validés dans des listes fermées, la semaine est le lundi (Europe/Paris).
 * Le droit de voir l'écran (directeur, administrateur) est exigé par l'appelant. Intercontrat et congés viennent de l'activité à 4 semaines (US-019),
 * le TACE des chiffres de la BU (US-020) : un seul endroit par formule.
 *
 * shortcut: le TACE reste celui de l'entité entière même quand un profil est filtré (les temps ne sont pas ventilés par profil) ; à ventiler si la finance le demande.
 */
final readonly class ConsulterRessourcesHandler
{
    private const int SEMAINES_RESUME = 4;
    private const int SEMAINES_PERSONNES = 6;

    public function __construct(
        private RessourcesLecture $lecture,
        private BesoinsLecture $besoins,
        private SeuilsOccupationRepository $seuils,
        private ConsulterActiviteHandler $activite,
        private ChiffresBuHandler $chiffres,
        private Horloge $horloge,
    ) {}

    /** @throws \InvalidArgumentException horizon, profil, client ou type hors de leur liste */
    public function __invoke(?string $horizon = null, ?string $profil = null, ?string $client = null, ?string $type = null): Ressources
    {
        $periode = null === $horizon ? HorizonRessources::DouzeSemaines : (HorizonRessources::tryFrom($horizon) ?? throw new FiltreInconnu('Horizon inconnu : 12s, 4s, 6m ou 12m attendu.', 'Horizon inconnu : ' . implode(', ', array_map(static fn(HorizonRessources $h): string => $h->libelle(), HorizonRessources::cases())) . ' attendu.'));
        $profils = $this->lecture->profils();
        if (null !== $profil && !\in_array($profil, $profils, true)) {
            throw new \InvalidArgumentException('Profil inconnu.');
        }
        $filtre = FiltreAffectations::depuis($client, $type);
        $lundis = $this->lundis($periode->semaines());
        $lignes = $this->lecture->personnes($lundis[0], $lundis[\count($lundis) - 1], $profil, $filtre);
        $seuils = $this->seuils->seuils();
        $couvertures = $this->besoins->couvertures($lundis[0], $lundis[\count($lundis) - 1], $profil, null, $filtre);
        /** @var non-empty-list<\DateTimeImmutable> $premiers */
        $premiers = \array_slice($lundis, 0, self::SEMAINES_RESUME);
        $semainesPersonnes = \array_slice($lundis, 0, self::SEMAINES_PERSONNES);
        $aTraiter = $this->personnesATraiter($lignes, $semainesPersonnes, $seuils);
        $derniere = $premiers[\count($premiers) - 1];
        $profilsLignes = self::parProfil($lignes, $couvertures, $derniere);

        return new Ressources(
            $periode,
            $profil,
            $profils,
            $this->lecture->affectationsConnues($lundis[0], $lundis[\count($lundis) - 1], $filtre),
            array_map(fn(\DateTimeImmutable $lundi): SemaineRessources => self::semaine($lundi, $lignes), $lundis),
            ($this->activite)(self::SEMAINES_RESUME, $profil),
            $this->tace(),
            self::tuileBesoins($couvertures, $derniere),
            $seuils,
            $semainesPersonnes,
            $aTraiter,
            $profilsLignes,
            self::actions($couvertures, $aTraiter, $derniere, $profilsLignes),
            self::provisoires($lignes, $derniere),
            $filtre,
            $this->lecture->clients(),
            \count(array_unique(array_map(static fn(OccupationPersonneSemaine $l): string => $l->personneId, $lignes))),
        );
    }

    /** @return non-empty-list<\DateTimeImmutable> */
    private function lundis(int $semaines): array
    {
        $aujourdhui = $this->horloge->aujourdhui();
        $suivant = $aujourdhui->modify('monday this week')->modify('+1 week');

        return array_map(static fn(int $rang): \DateTimeImmutable => $suivant->modify(\sprintf('+%d weeks', $rang)), range(0, $semaines - 1));
    }

    private function tace(): ?ChiffreBu
    {
        return array_find(($this->chiffres)()->chiffres, static fn(ChiffreBu $c): bool => new Tace()->code() === $c->code);
    }

    /** @param list<OccupationPersonneSemaine> $lignes */
    private static function semaine(\DateTimeImmutable $lundi, array $lignes): SemaineRessources
    {
        $duJour = array_values(array_filter($lignes, static fn(OccupationPersonneSemaine $l): bool => $l->semaine == $lundi));

        return new SemaineRessources(
            $lundi,
            (int) $lundi->format('W'),
            self::somme($duJour, static fn(OccupationPersonneSemaine $l): Quantite => $l->capaciteNette()),
            self::somme($duJour, static fn(OccupationPersonneSemaine $l): Quantite => $l->ferme),
            self::somme($duJour, static fn(OccupationPersonneSemaine $l): Quantite => $l->provisoire),
        );
    }

    /**
     * @param list<OccupationPersonneSemaine>              $lignes
     * @param \Closure(OccupationPersonneSemaine): Quantite $jours
     */
    private static function somme(array $lignes, \Closure $jours): Quantite
    {
        return array_reduce($lignes, static fn(Quantite $total, OccupationPersonneSemaine $l): Quantite => $total->plus($jours($l)), Quantite::zero());
    }

    /**
     * @param list<OccupationPersonneSemaine> $lignes
     * @param list<\DateTimeImmutable>        $lundis
     *
     * @return list<PersonneATraiter>
     */
    private function personnesATraiter(array $lignes, array $lundis, SeuilsOccupation $seuils): array
    {
        $parPersonne = [];
        foreach ($lignes as $ligne) {
            if (\in_array($ligne->semaine, $lundis, false)) {
                $parPersonne[$ligne->personneId][] = $ligne;
            }
        }
        $personnes = [];
        foreach ($parPersonne as $id => $semaines) {
            $cellules = array_map(static fn(OccupationPersonneSemaine $l): CelluleOccupation => new CelluleOccupation($l->semaine, $l->statut($seuils), $l->taux()), $semaines);
            if (array_any($cellules, static fn(CelluleOccupation $c): bool => $c->statut->aTraiter())) {
                $personnes[] = new PersonneATraiter((string) $id, $semaines[0]->nom, $semaines[0]->profil, $cellules);
            }
        }
        usort($personnes, static fn(PersonneATraiter $a, PersonneATraiter $b): int => [!$a->peutEtreStaffee(), -$a->semainesLibres(), $a->nom] <=> [!$b->peutEtreStaffee(), -$b->semainesLibres(), $b->nom]);

        return $personnes;
    }

    /** @param list<LigneCouverture> $couvertures */
    private static function tuileBesoins(array $couvertures, \DateTimeImmutable $derniere): BesoinsNonCouverts
    {
        $resume = array_filter($couvertures, static fn(LigneCouverture $l): bool => $l->semaine <= $derniere && !$l->estCouvert());
        $jours = array_reduce($resume, static fn(Quantite $total, LigneCouverture $l): Quantite => $total->plus($l->nonCouvert()), Quantite::zero());

        return new BesoinsNonCouverts([] !== $couvertures, $jours, \count(array_unique(array_map(static fn(LigneCouverture $l): string => $l->projetId, $resume))));
    }

    /**
     * @param list<LigneCouverture> $couvertures
     * @param list<PersonneATraiter> $personnes
     * @param list<LigneProfil>      $profils
     *
     * @return list<ActionBesoin> les plus gros besoins d'abord
     */
    private static function actions(array $couvertures, array $personnes, \DateTimeImmutable $derniere, array $profils): array
    {
        $groupes = [];
        foreach ($couvertures as $ligne) {
            if ($ligne->semaine <= $derniere && !$ligne->estCouvert()) {
                $groupes[$ligne->projetId . '|' . $ligne->profil][] = $ligne;
            }
        }
        $joursLibres = array_column(array_map(static fn(LigneProfil $p): array => ['profil' => $p->profil, 'jours' => $p->joursLibres], $profils), 'jours', 'profil');
        $actions = array_map(static fn(array $lignes): ActionBesoin => new ActionBesoin(
            $lignes[0]->projetNom,
            $lignes[0]->profil,
            array_reduce($lignes, static fn(Quantite $total, LigneCouverture $l): Quantite => $total->plus($l->nonCouvert()), Quantite::zero()),
            self::libres($personnes, $lignes[0]->profil, $derniere),
            $joursLibres[$lignes[0]->profil] ?? Quantite::zero(),
        ), array_values($groupes));
        usort($actions, static fn(ActionBesoin $a, ActionBesoin $b): int => [$b->jours->centiemes(), $a->projet] <=> [$a->jours->centiemes(), $b->projet]);

        return $actions;
    }

    /**
     * @param list<PersonneATraiter> $personnes
     *
     * @return list<PersonneLibre>
     */
    private static function libres(array $personnes, string $profil, \DateTimeImmutable $derniere): array
    {
        $libres = [];
        foreach ($personnes as $personne) {
            // Même fenêtre que le besoin et le tableau des profils : une semaine libre au-delà de la dernière semaine du résumé n'est pas proposée.
            $semaines = $personne->profil === $profil ? array_values(array_filter($personne->cellules, static fn(CelluleOccupation $c): bool => StatutOccupation::Libre === $c->statut && $c->semaine <= $derniere)) : [];
            if ([] !== $semaines) {
                $libres[] = new PersonneLibre($personne->nom, (int) $semaines[0]->semaine->format('W'), (int) $semaines[\count($semaines) - 1]->semaine->format('W'));
            }
        }

        return $libres;
    }

    /** @param list<OccupationPersonneSemaine> $lignes */
    private static function provisoires(array $lignes, \DateTimeImmutable $derniere): ProvisoiresAConfirmer
    {
        $provisoires = array_values(array_filter($lignes, static fn(OccupationPersonneSemaine $l): bool => $l->semaine <= $derniere && !$l->provisoire->estNul()));

        return new ProvisoiresAConfirmer(\count($provisoires), $provisoires[0]->semaine ?? null);
    }

    /**
     * @param list<OccupationPersonneSemaine> $lignes
     * @param list<LigneCouverture>           $couvertures
     *
     * @return list<LigneProfil>
     */
    private static function parProfil(array $lignes, array $couvertures, \DateTimeImmutable $derniere): array
    {
        $parProfil = [];
        foreach ($lignes as $ligne) {
            if (null !== $ligne->profil && $ligne->semaine <= $derniere) {
                $parProfil[$ligne->profil][] = $ligne;
            }
        }
        ksort($parProfil);

        return array_map(static function (array $semaines, string $profil) use ($couvertures, $derniere): LigneProfil {
            /** @var list<OccupationPersonneSemaine> $semaines */
            $libres = array_reduce($semaines, static fn(Quantite $total, OccupationPersonneSemaine $l): Quantite => $total->plus($l->joursLibres()), Quantite::zero());
            $besoin = array_reduce(
                array_filter($couvertures, static fn(LigneCouverture $l): bool => $l->profil === $profil && $l->semaine <= $derniere),
                static fn(Quantite $total, LigneCouverture $l): Quantite => $total->plus($l->nonCouvert()),
                Quantite::zero(),
            );

            return new LigneProfil($profil, \count(array_unique(array_map(static fn(OccupationPersonneSemaine $l): string => $l->personneId, $semaines))), $libres, $besoin);
        }, $parProfil, array_keys($parProfil));
    }
}
