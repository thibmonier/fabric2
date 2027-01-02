<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Application\ConsulterFinance;

use App\Statistiques\Domain\FormulesProjetFinance;
use App\Statistiques\Domain\MargePerduProjet;
use App\Statistiques\Domain\ProjetFinance;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\StatutMargeFinance;

/** Lignes du tableau : seuls les projets actifs sur la période (du temps facturable ou une facture) y figurent, les marges, le produit, le reste à facturer et l'avance (qui redonnent le CA produit) se calculent seulement si les coûts sont visibles. */
final class LignesFinance
{
    /**
     * @param list<ProjetFinance> $projets
     *
     * @return list<LigneFinance>
     */
    public static function depuis(array $projets, bool $coutsVisibles, ColonneFinance $tri, bool $descendant): array
    {
        $actifs = array_filter($projets, static fn(ProjetFinance $p): bool => !$p->joursPeriode->estNul() || null !== $p->facture);
        $lignes = array_map(static fn(ProjetFinance $p): LigneFinance => self::ligne($p, $coutsVisibles), array_values($actifs));
        usort($lignes, static fn(LigneFinance $a, LigneFinance $b): int => self::comparer($a, $b, $tri, $descendant));

        return $lignes;
    }

    private static function ligne(ProjetFinance $p, bool $coutsVisibles): LigneFinance
    {
        $produit = $coutsVisibles ? FormulesProjetFinance::produit($p) : null;
        $facture = $p->facture;
        $vendue = $coutsVisibles ? FormulesProjetFinance::margeVendue($p) : null;
        $terminaison = $coutsVisibles ? FormulesProjetFinance::margeATerminaison($p) : null;
        $ecart = $coutsVisibles ? self::ecart($p) : null;
        [$reste, $avance] = null === $produit ? [null, null] : self::resteEtAvance($produit, $facture ?? Quantite::zero());

        return new LigneFinance(
            $p->id,
            $p->nom,
            $p->client,
            $p->montant,
            $produit,
            $facture,
            $reste,
            $avance,
            $vendue,
            $terminaison,
            $ecart,
            MargePerduProjet::euros($p->montant, $vendue, $terminaison),
            null === $ecart ? null : FormulesProjetFinance::ecartEuros($p, $ecart),
            null === $ecart ? null : StatutMargeFinance::depuis($ecart),
            $p->sante,
        );
    }

    private static function ecart(ProjetFinance $p): ?Quantite
    {
        $vendue = FormulesProjetFinance::margeVendue($p);
        $terminaison = FormulesProjetFinance::margeATerminaison($p);

        return null === $vendue || null === $terminaison ? null : $vendue->moins($terminaison);
    }

    /** @return array{Quantite, Quantite} le reste à facturer et la facturation d'avance, jamais négatifs */
    private static function resteEtAvance(Quantite $produit, Quantite $facture): array
    {
        return $facture->plusGrandQue($produit) ? [Quantite::zero(), $facture->moins($produit)] : [$produit->moins($facture), Quantite::zero()];
    }

    private static function comparer(LigneFinance $a, LigneFinance $b, ColonneFinance $tri, bool $descendant): int
    {
        if (ColonneFinance::Nom === $tri) {
            return $descendant ? strcmp($b->nom, $a->nom) : strcmp($a->nom, $b->nom);
        }
        [$x, $y] = [self::valeur($a, $tri), self::valeur($b, $tri)];
        // Une valeur absente passe toujours après les autres, quel que soit le sens.
        if (null === $x || null === $y) {
            return (null === $x ? 1 : 0) - (null === $y ? 1 : 0);
        }

        return $descendant ? $y <=> $x : $x <=> $y;
    }

    private static function valeur(LigneFinance $ligne, ColonneFinance $tri): ?int
    {
        return match ($tri) {
            ColonneFinance::MargePerdue => $ligne->margePerdue?->centiemes(),
            ColonneFinance::Produit => $ligne->produit?->centiemes(),
            ColonneFinance::Contrat => $ligne->montant->centiemes(),
            ColonneFinance::Facture => $ligne->facture?->centiemes(),
            ColonneFinance::Nom => null,
        };
    }
}
