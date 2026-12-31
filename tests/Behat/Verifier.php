<?php

declare(strict_types=1);

namespace App\Tests\Behat;

// Assertions minimales : le formateur d'échecs de PHPUnit exige sa propre configuration, absente sous Behat.
final class Verifier
{
    public static function vrai(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new \RuntimeException($message);
        }
    }

    /** Espaces insécables (milliers, unité) ramenés à une espace : les scénarios s'écrivent avec des espaces ordinaires. */
    public static function texte(string $texte): string
    {
        return str_replace(["\u{A0}", "\u{202F}"], ' ', $texte);
    }

    public static function egal(mixed $attendu, mixed $reel, string $contexte = ''): void
    {
        self::vrai($attendu === $reel, \sprintf(
            '%s Attendu %s, obtenu %s.',
            $contexte,
            json_encode($attendu, JSON_UNESCAPED_UNICODE),
            json_encode($reel, JSON_UNESCAPED_UNICODE),
        ));
    }
}
