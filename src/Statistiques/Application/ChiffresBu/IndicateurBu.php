<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Application\ChiffresBu;

use App\Statistiques\Domain\CaProduit;
use App\Statistiques\Domain\CarnetCommandes;
use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Domain\MargeBu;
use App\Statistiques\Domain\MoisChiffres;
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
        return self::CaProduit === $this || self::Marge === $this;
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
}
