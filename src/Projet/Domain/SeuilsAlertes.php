<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Seuils des règles du moteur, lus en base ; sans ligne, les valeurs du CDC §10 s'appliquent (jamais d'alerte muette). */
final readonly class SeuilsAlertes
{
    /** @param array<string, SeuilsRegle> $reglages par code de règle */
    public function __construct(private array $reglages) {}

    public static function parDefaut(): self
    {
        return new self([]);
    }

    public function pour(string $regle): SeuilsRegle
    {
        return $this->reglages[$regle] ?? self::defaut($regle);
    }

    private static function defaut(string $regle): SeuilsRegle
    {
        return match ($regle) {
            RegleDeriveBudget::CODE => new SeuilsRegle(500, 1000),
            RegleSansPointHebdo::CODE => new SeuilsRegle(300, null),
            RegleResteAFaireAncien::CODE => new SeuilsRegle(1400, 2800),
            default => new SeuilsRegle(null, null),
        };
    }
}
