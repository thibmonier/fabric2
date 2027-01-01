<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Application\ConsulterFinance;

/** Colonnes triables du tableau « Marge et facturation par projet » ; la marge perdue (décroissante) est le tri par défaut ; elle révèle les coûts, et le produit le CA produit. */
enum ColonneFinance: string
{
    case MargePerdue = 'marge_perdue';
    case Produit = 'produit';
    case Contrat = 'contrat';
    case Facture = 'facture';
    case Nom = 'nom';

    /** Valeur inconnue ou absente : tri par défaut, jamais d'erreur (le paramètre vient de l'adresse). */
    public static function depuis(?string $valeur): self
    {
        return null === $valeur ? self::MargePerdue : (self::tryFrom($valeur) ?? self::MargePerdue);
    }

    public function libelle(): string
    {
        return match ($this) {
            self::MargePerdue => 'marge perdue',
            self::Produit => 'produit',
            self::Contrat => 'contrat',
            self::Facture => 'facturé',
            self::Nom => 'projet',
        };
    }

    public function revelerCout(): bool
    {
        return self::MargePerdue === $this || self::Produit === $this;
    }
}
