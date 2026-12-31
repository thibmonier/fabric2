<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Application\ChiffresBu;

use App\Statistiques\Domain\CaProduit;
use App\Statistiques\Domain\CarnetCommandes;
use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Domain\MargeBu;
use App\Statistiques\Domain\MoisChiffres;
use App\Statistiques\Domain\ProjetCarnet;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\Tace;
use App\Statistiques\Domain\TjmRealise;

/** Les huit chiffres de la BU, dans l'ordre de l'écran. La valeur est la formule du domaine ; ici seulement libellé, unité, source et cible. */
enum IndicateurBu: string
{
    case Tace = 'tace';
    case Intercontrat = 'intercontrat';
    case Conges = 'conges';
    case CaProduit = 'ca_produit';
    case Marge = 'marge';
    case TjmRealise = 'tjm_realise';
    case Carnet = 'carnet';
    case Facturation = 'facturation';

    public function libelle(): string
    {
        return match ($this) {
            self::Tace => 'TACE',
            self::Intercontrat => 'Intercontrat',
            self::Conges => 'Congés',
            self::CaProduit => 'CA produit',
            self::Marge => 'Marge',
            self::TjmRealise => 'TJM réalisé',
            self::Carnet => 'Carnet de commandes',
            self::Facturation => 'Facturation du mois',
        };
    }

    /** « pct » (pourcentage) ou « eur » (euros). */
    public function unite(): string
    {
        return match ($this) {
            self::Tace, self::Intercontrat, self::Conges, self::Marge => 'pct',
            default => 'eur',
        };
    }

    public function formule(): string
    {
        return match ($this) {
            self::Tace => Tace::FORMULE,
            self::Intercontrat => 'max(0, jours disponibles − jours affectés en ferme ou en provisoire) ÷ jours disponibles',
            self::Conges => 'jours de congés ÷ (personnes facturables × jours ouvrés)',
            self::CaProduit => CaProduit::FORMULE,
            self::Marge => MargeBu::FORMULE,
            self::TjmRealise => TjmRealise::FORMULE,
            self::Carnet => CarnetCommandes::FORMULE,
            self::Facturation => 'Σ des échéances facturées ou encaissées dont la date de facturation est dans le mois',
        };
    }

    /** Source d'import dont la fraîcheur s'affiche : temps, affectations, absences ou echeances. */
    public function source(): string
    {
        return match ($this) {
            self::Tace, self::CaProduit, self::Marge, self::TjmRealise, self::Carnet => 'temps',
            self::Intercontrat => 'affectations',
            self::Conges => 'absences',
            self::Facturation => 'echeances',
        };
    }

    /** Vrai quand le chiffre révélerait le coût d'une personne : il passe par le masquage des coûts (US-008). */
    public function revelerCout(): bool
    {
        // Le TJM × ses jours valorisés redonne le CA produit : il se masque avec lui.
        return self::CaProduit === $this || self::Marge === $this || self::TjmRealise === $this;
    }

    public function valeur(MoisChiffres $mois): ?Quantite
    {
        return match ($this) {
            self::Tace => $mois->tace(),
            self::Intercontrat => $mois->intercontrat(),
            self::Conges => $mois->conges(),
            self::CaProduit => $mois->caProduit(),
            self::Marge => $mois->marge(),
            self::TjmRealise => $mois->tjmRealise(),
            self::Carnet => $mois->carnet(),
            self::Facturation => $mois->facturation(),
        };
    }

    /** @return array{?Quantite, ?Quantite} minimum et maximum de la cible, nuls quand elle n'existe pas */
    public function cible(CiblesBu $cibles): array
    {
        return match ($this) {
            self::Tace => [$cibles->taceMin, null],
            self::CaProduit => [$cibles->caProduitMin, $cibles->caProduitMax],
            default => [null, null],
        };
    }

    /**
     * Termes du calcul affichés au détail d'un chiffre, tirés des mêmes données que sa valeur.
     *
     * @return list<Operande>
     */
    public function operandes(MoisChiffres $mois): array
    {
        $sansAffectation = null === $mois->affectes || null === $mois->disponibleStaffe ? null : $mois->disponibleStaffe->moins($mois->affectes);

        return match ($this) {
            self::Tace => [new Operande('Jours facturés', $mois->joursFacturables, 'j'), new Operande('Jours disponibles', $mois->disponible, 'j')],
            self::Intercontrat => [new Operande('Jours sans affectation', $sansAffectation?->estNegatif() ? Quantite::zero() : $sansAffectation, 'j'), new Operande('Jours disponibles des semaines staffées', $mois->disponibleStaffe, 'j')],
            self::Conges => [new Operande('Jours de congés', $mois->conges, 'j'), new Operande('Jours ouvrés de l\'effectif', $mois->disponible?->plus($mois->conges), 'j')],
            self::CaProduit => [new Operande('Projets valorisés', Quantite::depuis((string) \count(array_filter($mois->projets, static fn($p): bool => null !== CaProduit::deProjet($p->montant, $p->budgetJours, $p->jours)))), 'n')],
            self::Marge => [new Operande('CA produit', $mois->caProduit(), 'eur'), new Operande('Coût des jours produits', $mois->coutDesJoursValorises(), 'eur')],
            self::TjmRealise => [new Operande('CA produit', $mois->caProduit(), 'eur'), new Operande('Jours valorisés', $mois->joursValorises(), 'j')],
            self::Carnet => [new Operande('Projets au carnet', Quantite::depuis((string) \count(array_filter($mois->carnet, static fn(ProjetCarnet $p): bool => null !== CarnetCommandes::deProjet($p->montant, $p->consomme, $p->resteAFaire)))), 'n')],
            self::Facturation => [new Operande('Échéances facturées', $mois->facturation(), 'eur')],
        };
    }
}
