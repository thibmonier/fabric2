<?php

declare(strict_types=1);

// Story: US-062

namespace App\Projet\Domain;

/**
 * Détail des temps d'un projet : une ligne par personne, profil ou lot, une colonne par semaine, avec les totaux de ligne, de colonne et général.
 * Le total général est le même quel que soit le découpage (la somme de tous les temps). Tout ce qui est absent est `null`.
 */
final readonly class DetailTemps
{
    private const string SANS_PROFIL = 'Sans profil';
    private const string SANS_LOT = 'Sans lot';

    /**
     * @param list<\DateTimeImmutable>  $semaines     lundis des colonnes
     * @param list<LigneDetailTemps>    $lignes
     * @param list<?int>                $totauxSemaines
     * @param list<int>                 $signalements nombre de personnes ayant des temps non saisis, par semaine
     */
    private function __construct(
        public DecoupageTemps $decoupage,
        public array $semaines,
        public array $lignes,
        public array $totauxSemaines,
        public ?int $totalGeneral,
        public array $signalements,
    ) {}

    /**
     * @param list<\DateTimeImmutable> $semaines  lundis des colonnes ; les temps d'une autre semaine sont ignorés
     * @param list<LigneTemps>         $temps
     * @param list<NonSaisi>           $nonSaisis
     */
    public static function regrouper(DecoupageTemps $decoupage, array $semaines, array $temps, array $nonSaisis): self
    {
        $colonnes = array_map(static fn(\DateTimeImmutable $s): string => $s->format('Y-m-d'), $semaines);
        $temps = array_values(array_filter($temps, static fn(LigneTemps $t): bool => \in_array($t->semaine->format('Y-m-d'), $colonnes, true)));
        $nonSaisis = array_values(array_filter($nonSaisis, static fn(NonSaisi $n): bool => \in_array($n->semaine->format('Y-m-d'), $colonnes, true)));

        return new self(
            $decoupage,
            $semaines,
            self::lignes($decoupage, $colonnes, $temps, $nonSaisis),
            array_map(static fn(string $c): ?int => self::somme(array_filter($temps, static fn(LigneTemps $t): bool => $t->semaine->format('Y-m-d') === $c), static fn(LigneTemps $t): int => $t->jours), $colonnes),
            self::somme($temps, static fn(LigneTemps $t): int => $t->jours),
            array_map(static fn(string $c): int => \count(array_unique(array_map(static fn(NonSaisi $n): string => $n->personneId, array_filter($nonSaisis, static fn(NonSaisi $n): bool => $n->semaine->format('Y-m-d') === $c)))), $colonnes),
        );
    }

    public function estVide(): bool
    {
        return null === $this->totalGeneral;
    }

    /**
     * @param list<string>     $colonnes
     * @param list<LigneTemps> $temps
     * @param list<NonSaisi>   $nonSaisis
     *
     * @return list<LigneDetailTemps>
     */
    private static function lignes(DecoupageTemps $decoupage, array $colonnes, array $temps, array $nonSaisis): array
    {
        $cles = [];
        foreach ($temps as $t) {
            $cles[self::cleTemps($decoupage, $t)] = self::libelleTemps($decoupage, $t);
        }
        foreach ($nonSaisis as $n) {
            null !== ($cle = self::cleNonSaisi($decoupage, $n)) && $cles[$cle] = self::libelleNonSaisi($decoupage, $n);
        }
        uasort($cles, static fn(string $a, string $b): int => [self::estSans($a), $a] <=> [self::estSans($b), $b]);

        $lignes = [];
        foreach ($cles as $cle => $libelle) {
            $cellules = array_map(static fn(string $c): CelluleTemps => new CelluleTemps(
                self::somme(array_filter($temps, static fn(LigneTemps $t): bool => self::cleTemps($decoupage, $t) === (string) $cle && $t->semaine->format('Y-m-d') === $c), static fn(LigneTemps $t): int => $t->jours),
                self::somme(array_filter($nonSaisis, static fn(NonSaisi $n): bool => self::cleNonSaisi($decoupage, $n) === (string) $cle && $n->semaine->format('Y-m-d') === $c), static fn(NonSaisi $n): int => $n->jours),
            ), $colonnes);
            $lignes[] = new LigneDetailTemps($libelle, $cellules, self::somme(array_filter($cellules, static fn(CelluleTemps $c): bool => null !== $c->jours), static fn(CelluleTemps $c): int => (int) $c->jours));
        }

        return $lignes;
    }

    private static function cleTemps(DecoupageTemps $decoupage, LigneTemps $t): string
    {
        return match ($decoupage) {
            DecoupageTemps::Personne => $t->personneId,
            DecoupageTemps::Profil => $t->profil ?? self::SANS_PROFIL,
            DecoupageTemps::Lot => $t->lot ?? self::SANS_LOT,
        };
    }

    private static function libelleTemps(DecoupageTemps $decoupage, LigneTemps $t): string
    {
        return DecoupageTemps::Personne === $decoupage ? $t->personne : self::cleTemps($decoupage, $t);
    }

    /** Les affectations n'ont pas de lot : un non-saisi n'a pas de ligne par lot, il est seulement compté dans les signalements. */
    private static function cleNonSaisi(DecoupageTemps $decoupage, NonSaisi $n): ?string
    {
        return match ($decoupage) {
            DecoupageTemps::Personne => $n->personneId,
            DecoupageTemps::Profil => $n->profil ?? self::SANS_PROFIL,
            DecoupageTemps::Lot => null,
        };
    }

    private static function libelleNonSaisi(DecoupageTemps $decoupage, NonSaisi $n): string
    {
        return DecoupageTemps::Personne === $decoupage ? $n->personne : ($n->profil ?? self::SANS_PROFIL);
    }

    private static function estSans(string $libelle): bool
    {
        return self::SANS_PROFIL === $libelle || self::SANS_LOT === $libelle;
    }

    /**
     * @template T
     *
     * @param iterable<T>       $elements
     * @param callable(T): int  $valeur
     */
    private static function somme(iterable $elements, callable $valeur): ?int
    {
        $total = null;
        foreach ($elements as $element) {
            $total = ($total ?? 0) + $valeur($element);
        }

        return $total;
    }
}
