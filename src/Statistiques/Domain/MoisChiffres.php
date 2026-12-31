<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/**
 * Données brutes d'un mois et valeurs des huit chiffres qui s'en déduisent (ADR-009). Une donnée nulle n'a pas été importée : le chiffre est absent, jamais nul.
 * `disponible` = personnes facturables × jours ouvrés − congés (nul sans personne facturable) ; `joursFacturables` nul sans aucun temps importé ;
 * `affectes` nul sans aucune affectation, `disponibleStaffe` = le disponible des seules semaines qui ont au moins une affectation (l'intercontrat ne juge pas
 * une semaine dont le staffing n'est pas connu) ; `facture` nul sans échéance facturée ; `complements` nul quand la lecture ne les fournit pas (sous-lignes des tuiles, US-044).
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
        public ?ComplementsMois $complements = null,
    ) {}

    public static function vide(Periode $periode): self
    {
        return new self($periode, null, null, Quantite::zero(), null, null, 0, [], [], null);
    }

    public function avecComplements(ComplementsMois $complements): self
    {
        return new self($this->periode, $this->joursFacturables, $this->disponible, $this->conges, $this->affectes, $this->disponibleStaffe, $this->personnes, $this->projets, $this->carnet, $this->facture, $complements);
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
        return $this->contrats()->caProduit();
    }

    public function marge(): ?Quantite
    {
        return $this->contrats()->marge();
    }

    public function tjmRealise(): ?Quantite
    {
        return $this->contrats()->tjmRealise();
    }

    public function carnet(): ?Quantite
    {
        return $this->contrats()->carnet();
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
        return $this->contrats()->joursValorises();
    }

    /** Un seul tarif manquant rend le coût, donc la marge, non calculables : jamais une marge trompeuse. */
    public function coutDesJoursValorises(): ?Quantite
    {
        return $this->contrats()->coutDesJoursValorises();
    }

    public function nombreDeProjetsValorises(): int
    {
        return $this->contrats()->nombreValorises();
    }

    public function nombreDeProjetsAuCarnet(): int
    {
        return $this->contrats()->nombreAuCarnet();
    }

    /** Famille « contrats » : projets valorisés du mois et carnet de commandes. */
    private function contrats(): ProjetsDuMois
    {
        return new ProjetsDuMois($this->projets, $this->carnet);
    }
}
