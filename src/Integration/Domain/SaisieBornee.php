<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Une saisie reprise dans un message d'erreur : bornée pour ne gonfler ni la réponse ni le journal. */
final readonly class SaisieBornee
{
    public const int LONGUEUR_MAX = 50;

    public static function de(string $saisie): string
    {
        return mb_strlen($saisie) > self::LONGUEUR_MAX ? mb_substr($saisie, 0, self::LONGUEUR_MAX) . '…' : $saisie;
    }
}
