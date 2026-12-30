<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/**
 * Données brutes d'un mois et valeurs des huit chiffres qui s'en déduisent (ADR-009). Une donnée nulle n'a pas été importée : le chiffre est absent, jamais nul.
 * `disponible` = personnes facturables × jours ouvrés − congés (nul sans personne facturable) ; `joursFacturables` nul sans aucun temps importé ;
 * `affectes` nul sans aucune affectation, `disponibleStaffe` = le disponible des seules semaines qui ont au moins une affectation (l'intercontrat ne juge pas
 * une semaine dont le staffing n'est pas connu) ; `facture` nul sans échéance facturée.
 */
final readonly class MoisChiffres
{
    /**
     * @param list<ProjetValorise> $projets
     * @param list<ProjetCarnet>   $carnet
     */
    public function __construct(
        public Periode $periode,
        public ?Quantite $joursFacturables,
        public ?Quantite $disponible,
        public Quantite $conges,
        public ?Quantite $affectes,
        public ?Quantite $disponibleStaffe,
        public int $personnes,
        public array $projets,
        public array $carnet,
        public ?Quantite $facture,
    ) {}

    public static function vide(Periode $periode): self
    {
        return new self($periode, null, null, Quantite::zero(), null, null, 0, [], [], null);
    }

    public function tace(): ?Quantite
    {
        return null === $this->joursFacturables || null === $this->disponible ? null : Tace::calculer($this->joursFacturables, $this->disponible);
    }

    public function intercontrat(): ?Quantite
    {
        if (null === $this->affectes || null === $this->disponibleStaffe || $this->disponibleStaffe->estNul() || $this->disponibleStaffe->estNegatif()) {
            return null;
        }
        $sansAffectation = $this->disponibleStaffe->moins($this->affectes);

        // shortcut: les jours affectés ne sont pas plafonnés par personne ; un sur-staffing masque de l'intercontrat. À reprendre avec fait_quotidien_personne.
        return Quantite::depuis(($sansAffectation->estNegatif() ? Quantite::zero() : $sansAffectation)->enPourcentDe($this->disponibleStaffe));
    }

    public function conges(): ?Quantite
    {
        if (null === $this->disponible) {
            return null;
        }
        $capacite = $this->disponible->plus($this->conges);

        return $capacite->estNul() ? null : Quantite::depuis($this->conges->enPourcentDe($capacite));
    }

    public function caProduit(): ?Quantite
    {
        return CaProduit::total(array_map(static fn(ProjetValorise $p): ?Quantite => CaProduit::deProjet($p->montant, $p->budgetJours, $p->jours), $this->projets));
    }

    public function marge(): ?Quantite
    {
        return MargeBu::pourcentage($this->caProduit(), $this->coutDesJoursValorises());
    }

    public function tjmRealise(): ?Quantite
    {
        return TjmRealise::calculer($this->caProduit(), $this->joursValorises());
    }

    public function carnet(): ?Quantite
    {
        return CarnetCommandes::total(array_map(static fn(ProjetCarnet $p): ?Quantite => CarnetCommandes::deProjet($p->montant, $p->consomme, $p->resteAFaire), $this->carnet));
    }

    public function facturation(): ?Quantite
    {
        return $this->facture;
    }

    /** Personnes facturables : la capacité (disponible + congés) divisée par les jours ouvrés du mois à date. */
    public function effectif(): int
    {
        if (null === $this->disponible || 0 === $this->periode->joursOuvres) {
            return 0;
        }

        return intdiv($this->disponible->plus($this->conges)->centiemes(), 100 * $this->periode->joursOuvres);
    }

    /** Jours facturables des seuls projets valorisés. */
    public function joursValorises(): Quantite
    {
        $valorises = array_filter($this->projets, static fn(ProjetValorise $p): bool => null !== CaProduit::deProjet($p->montant, $p->budgetJours, $p->jours));

        return array_reduce($valorises, static fn(Quantite $somme, ProjetValorise $p): Quantite => $somme->plus($p->jours), Quantite::zero());
    }

    /** Un seul tarif manquant rend le coût, donc la marge, non calculables : jamais une marge trompeuse. */
    public function coutDesJoursValorises(): ?Quantite
    {
        $couts = [];
        foreach ($this->projets as $projet) {
            if (null === CaProduit::deProjet($projet->montant, $projet->budgetJours, $projet->jours)) {
                continue;
            }
            if (null === $projet->cout) {
                return null;
            }
            $couts[] = $projet->cout;
        }

        return Somme::des($couts);
    }
}
