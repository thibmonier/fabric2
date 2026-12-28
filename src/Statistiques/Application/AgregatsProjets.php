<?php

declare(strict_types=1);

// Story: US-035

namespace App\Statistiques\Application;

use App\Statistiques\Domain\Quantite;

/**
 * Dérive et marge d'un ensemble de projets (accueils), calculées depuis les indicateurs déjà masqués de chaque projet :
 * rien n'est relu en base, donc rien ne peut révéler un coût que la fiche masque.
 *
 * Dérive : somme des atterrissages contre somme des budgets des projets où les deux existent.
 * Marge : pondérée par les montants des contrats (somme des marges en euros / somme des montants), sur les projets dont les deux marges
 * sont calculables. Un projet à marge masquée (US-008) est exclu et compté à part ; un projet sans marge calculable aussi.
 */
final readonly class AgregatsProjets
{
    public function __construct(
        public int $projets,
        public ?string $atterrissageJours,
        public ?string $budgetJours,
        public ?string $derivePourcentage,
        public int $projetsSansDerive,
        public ?string $margeATerminaison,
        public ?string $margeVendue,
        public ?string $ecartPoints,
        public int $projetsMasques,
        public int $projetsSansMarge,
    ) {}

    /** @param iterable<IndicateursProjet> $indicateurs */
    public static function depuis(iterable $indicateurs): self
    {
        $liste = iterator_to_array($indicateurs, false);
        [$atterrissage, $budget, $sansDerive] = self::sommesDerive($liste);
        $marges = self::sommesMarges($liste);
        $montant = $marges['montant'];
        $calculable = !$montant->estNul();

        return new self(
            \count($liste),
            null === $atterrissage ? null : $atterrissage->enTexte(),
            null === $budget ? null : $budget->enTexte(),
            null === $atterrissage || null === $budget || $budget->estNul() ? null : $atterrissage->moins($budget)->enPourcentDe($budget),
            $sansDerive,
            $calculable ? $marges['terminaison']->enPourcentDe($montant) : null,
            $calculable ? $marges['vendue']->enPourcentDe($montant) : null,
            $calculable ? Quantite::depuis($marges['terminaison']->enPourcentDe($montant))->moins(Quantite::depuis($marges['vendue']->enPourcentDe($montant)))->enTexte() : null,
            $marges['masques'],
            $marges['sansMarge'],
        );
    }

    /**
     * @param list<IndicateursProjet> $liste
     *
     * @return array{?Quantite, ?Quantite, int} somme des atterrissages, somme des budgets (nulles si aucun projet calculable), projets exclus
     */
    private static function sommesDerive(array $liste): array
    {
        $atterrissage = null;
        $budget = null;
        $exclus = 0;
        foreach ($liste as $indicateurs) {
            $a = $indicateurs->derive->termes['atterrissage'] ?? null;
            $b = $indicateurs->derive->termes['budget_revise'] ?? null;
            if (null === $a || null === $b) {
                ++$exclus;
                continue;
            }
            $atterrissage = ($atterrissage ?? Quantite::zero())->plus(Quantite::depuis($a));
            $budget = ($budget ?? Quantite::zero())->plus(Quantite::depuis($b));
        }

        return [$atterrissage, $budget, $exclus];
    }

    /**
     * @param list<IndicateursProjet> $liste
     *
     * @return array{montant: Quantite, terminaison: Quantite, vendue: Quantite, masques: int, sansMarge: int} sommes en euros
     */
    private static function sommesMarges(array $liste): array
    {
        $somme = ['montant' => Quantite::zero(), 'terminaison' => Quantite::zero(), 'vendue' => Quantite::zero(), 'masques' => 0, 'sansMarge' => 0];
        foreach ($liste as $indicateurs) {
            if (null !== $indicateurs->margeATerminaison->raisonMasquage) {
                ++$somme['masques'];
                continue;
            }
            $euros = self::margesEnEuros($indicateurs);
            if (null === $euros) {
                ++$somme['sansMarge'];
                continue;
            }
            $somme['montant'] = $somme['montant']->plus($euros['montant']);
            $somme['terminaison'] = $somme['terminaison']->plus($euros['terminaison']);
            $somme['vendue'] = $somme['vendue']->plus($euros['vendue']);
        }

        return $somme;
    }

    /** @return ?array{montant: Quantite, terminaison: Quantite, vendue: Quantite} marges en euros, ou null si l'une des deux marges n'est pas calculable */
    private static function margesEnEuros(IndicateursProjet $indicateurs): ?array
    {
        $t = $indicateurs->margeATerminaison;
        $v = $indicateurs->margeVendue;
        $termes = [$t->termes['montant_contrat'] ?? null, $t->termes['cout_consomme'] ?? null, $t->termes['cout_reste_a_faire'] ?? null, $t->termes['achats'] ?? null, $v->termes['cout_prevu'] ?? null];
        if (null === $t->valeur || null === $v->valeur || \in_array(null, $termes, true)) {
            return null;
        }
        [$montant, $consomme, $resteAFaire, $achats, $coutPrevu] = array_map(Quantite::depuis(...), $termes);

        return ['montant' => $montant, 'terminaison' => $montant->moins($consomme)->moins($resteAFaire)->moins($achats), 'vendue' => $montant->moins($coutPrevu)];
    }
}
