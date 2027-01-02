<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/**
 * Statut de la marge d'un projet de l'écran Finance, selon l'écart (marge vendue − marge à terminaison) en points : critique à partir de 6, vigilance à partir de 2 (choix du PO, sprint 7).
 * Les libellés parlent de marge : « Critique » reste réservé à la santé du projet (décision du PO du 02/01/2027) ; les valeurs (et cas) restent celles de l'API.
 * shortcut: seuils en constantes ; à stocker dans la table `seuil` quand la finance les aura validés (D5).
 */
enum StatutMargeFinance: string
{
    private const string VIGILANCE = '2.00';
    private const string CRITIQUE = '6.00';

    case Conforme = 'conforme';
    case Vigilance = 'vigilance';
    case Critique = 'critique';

    public static function depuis(Quantite $ecartPoints): self
    {
        return match (true) {
            !Quantite::depuis(self::CRITIQUE)->plusGrandQue($ecartPoints) => self::Critique,
            !Quantite::depuis(self::VIGILANCE)->plusGrandQue($ecartPoints) => self::Vigilance,
            default => self::Conforme,
        };
    }

    public function libelle(): string
    {
        return match ($this) {
            self::Conforme => 'Conforme',
            self::Vigilance => 'Sous la marge vendue',
            self::Critique => 'Très sous la marge vendue',
        };
    }

    /** Pastille de la maquette : la forme et le libellé portent le statut, la couleur n'est qu'un renfort. */
    public function pastille(): string
    {
        return match ($this) {
            self::Conforme => '●',
            self::Vigilance => '▲',
            self::Critique => '◆',
        };
    }
}
