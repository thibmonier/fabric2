<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Application\ConsulterFinance;

use App\Shared\Application\MasquageCouts;
use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\CiblesBuRepository;
use App\Statistiques\Domain\ClientFinance;
use App\Statistiques\Domain\DonneesFinance;
use App\Statistiques\Domain\FacturesAEmettre;
use App\Statistiques\Domain\FinanceLecture;
use App\Statistiques\Domain\FormulesProjetFinance;
use App\Statistiques\Domain\MoisFinance;
use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\PoidsClients;
use App\Statistiques\Domain\ProjetFinance;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SanteProjet;
use App\Statistiques\Domain\Somme;

/**
 * Écran et API Finance : même requête, même handler. Le droit (BU_VOIR_FINANCE) est exigé par l'appelant.
 * Le masquage des coûts (US-008) est appliqué ici, avant tout DTO : masqué, rien d'une marge ne sort, ni valeur, ni total, ni tri sur la marge perdue.
 * Le CA produit suit le même masquage (décision du PO du 01/01/2027) : série mensuelle, cible, produit par projet, reste à facturer, avance et tri par produit disparaissent aussi.
 */
final readonly class ConsulterFinanceHandler
{
    public function __construct(private FinanceLecture $lecture, private CiblesBuRepository $cibles, private MasquageCouts $masquage, private Horloge $horloge) {}

    public function __invoke(ConsulterFinance $requete): Finance
    {
        $jour = $this->horloge->aujourdhui();
        $donnees = $this->lecture->lire($requete->filtres, $jour);
        $masque = $this->masquage->raison($donnees->personnes);
        $visibles = null === $masque;
        // Trier par marge perdue ou par produit dirait l'ordre des marges ou du CA produit : sans les coûts, on trie par contrat, du plus grand au plus petit.
        $repli = !$visibles && $requete->tri->revelerCout();
        $tri = $repli ? ColonneFinance::Contrat : $requete->tri;
        $descendant = $repli || $requete->descendant;
        $lignes = LignesFinance::depuis($donnees->projets, $visibles, $tri, $descendant);
        $mois = $visibles ? $donnees->mois : array_map(static fn(MoisFinance $m): MoisFinance => new MoisFinance($m->periode, [], $m->facture, $m->aFacturer), $donnees->mois);
        $caProduit = [] === $mois ? null : $mois[\count($mois) - 1]->caProduit();
        $cibles = $this->cibles->cibles();
        $jugeable = !$requete->filtres->estActif();

        return new Finance(
            $requete->filtres,
            $masque,
            $mois,
            $visibles ? $cibles->caProduitMin : null,
            $visibles ? $cibles->caProduitMax : null,
            $caProduit,
            null !== $caProduit && $jugeable ? NiveauCible::evaluer($caProduit, $cibles->caProduitMin, $cibles->caProduitMax) : null,
            ...$this->tuilesMarge($donnees, $visibles),
            ...$this->tuilesCarnet($donnees->projets),
            ...$this->tuilesFacturation($lignes),
            ...[$donnees->retard, $lignes, $visibles ? Somme::des(array_map(static fn(LigneFinance $l): ?Quantite => $l->margePerdue, $lignes)) : null, $tri, $descendant],
            ...$this->blocsVentes($donnees),
            ...[$visibles ? self::sousMarge($lignes) : null],
            ...self::critiques($lignes, $visibles),
        );
    }

    /**
     * Factures à émettre et poids des clients : des montants de vente, pas des coûts, donc visibles des deux profils (décision du PO).
     * Ils ne dépendent pas du CA produit (contrats et échéances) : le masquage du CA produit de l'administrateur les laisse (décision du PO du 01/01/2027).
     *
     * @return array{FacturesAEmettre, PoidsClients}
     */
    private function blocsVentes(DonneesFinance $donnees): array
    {
        return [$donnees->aEmettre, PoidsClients::depuis($donnees->poids)];
    }

    /**
     * Les lignes du tableau où du montant est perdu, triées du plus grand au plus petit (à égalité, l'ordre du tableau) : le tableau lui-même peut être trié autrement.
     *
     * @param list<LigneFinance> $lignes
     *
     * @return list<LigneFinance>
     */
    private static function sousMarge(array $lignes): array
    {
        $perdants = array_values(array_filter($lignes, static fn(LigneFinance $l): bool => null !== $l->margePerdue && !$l->margePerdue->estNul()));
        usort($perdants, static fn(LigneFinance $a, LigneFinance $b): int => ($b->margePerdue?->centiemes() ?? 0) <=> ($a->margePerdue?->centiemes() ?? 0));

        return $perdants;
    }

    /**
     * La marge perdue des seuls projets de santé critique, avec leur nombre : la règle de l'accueil du directeur, qui cumule ces mêmes projets.
     *
     * @param list<LigneFinance> $lignes
     *
     * @return array{?Quantite, int}
     */
    private static function critiques(array $lignes, bool $visibles): array
    {
        $critiques = $visibles ? array_filter($lignes, static fn(LigneFinance $l): bool => SanteProjet::Critique === $l->sante && null !== $l->margePerdue) : [];

        return [Somme::des(array_map(static fn(LigneFinance $l): ?Quantite => $l->margePerdue, array_values($critiques))), \count($critiques)];
    }

    /** @return list<string> */
    public function chefsDeProjet(): array
    {
        return $this->lecture->chefsDeProjet();
    }

    /** @return list<ClientFinance> */
    public function clients(): array
    {
        return $this->lecture->clients();
    }

    /** @return array{?Quantite, ?Quantite} marge à terminaison et marge vendue de l'ensemble, pondérées par les contrats des projets où les deux sont calculables */
    private function tuilesMarge(DonneesFinance $donnees, bool $visibles): array
    {
        $calculables = $visibles ? array_values(array_filter($donnees->projets, static fn(ProjetFinance $p): bool => null !== FormulesProjetFinance::margeATerminaisonEuros($p) && null !== FormulesProjetFinance::margeVendueEuros($p))) : [];
        $montant = Somme::des(array_map(static fn(ProjetFinance $p): Quantite => $p->montant, $calculables));
        if (null === $montant || $montant->estNul()) {
            return [null, null];
        }

        return [$this->part($calculables, FormulesProjetFinance::margeATerminaisonEuros(...), $montant), $this->part($calculables, FormulesProjetFinance::margeVendueEuros(...), $montant)];
    }

    /**
     * @param list<ProjetFinance>                 $projets
     * @param \Closure(ProjetFinance): ?Quantite $euros
     */
    private function part(array $projets, \Closure $euros, Quantite $montant): Quantite
    {
        return Quantite::depuis((Somme::des(array_map($euros, $projets)) ?? Quantite::zero())->enPourcentDe($montant));
    }

    /**
     * @param list<ProjetFinance> $projets
     *
     * @return array{?Quantite, ?Quantite} le carnet et les jours signés des projets au reste à faire connu
     */
    private function tuilesCarnet(array $projets): array
    {
        $avecCarnet = array_values(array_filter($projets, static fn(ProjetFinance $p): bool => null !== FormulesProjetFinance::carnet($p)));

        return [Somme::des(array_map(FormulesProjetFinance::carnet(...), $projets)), Somme::des(array_map(static fn(ProjetFinance $p): Quantite => $p->budgetJours, $avecCarnet))];
    }

    /**
     * @param list<LigneFinance> $lignes
     *
     * @return array{?Quantite, ?Quantite} le reste à facturer et la facturation d'avance des projets du tableau
     */
    private function tuilesFacturation(array $lignes): array
    {
        return [Somme::des(array_map(static fn(LigneFinance $l): ?Quantite => $l->resteAFacturer, $lignes)), Somme::des(array_map(static fn(LigneFinance $l): ?Quantite => $l->avance, $lignes))];
    }
}
