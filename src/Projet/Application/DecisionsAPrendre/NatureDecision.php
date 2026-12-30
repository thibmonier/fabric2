<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Application\DecisionsAPrendre;

/** Ce que le directeur doit faire : répondre à une demande d'arbitrage, décider sur l'analyse du chef de projet, ou la demander. */
enum NatureDecision: string
{
    case Arbitrage = 'arbitrage';
    case Analyse = 'analyse';
    case SansAnalyse = 'sans_analyse';

    public function libelleAction(): string
    {
        return match ($this) {
            self::Arbitrage => 'Répondre à l\'arbitrage',
            self::Analyse => 'Décider',
            self::SansAnalyse => 'Demander l\'analyse',
        };
    }
}
