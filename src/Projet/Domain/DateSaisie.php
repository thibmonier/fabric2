<?php

declare(strict_types=1);

// Story: US-014, US-015

namespace App\Projet\Domain;

/** Une date de jour saisie « jj/mm/aaaa » à l'écran ou « aaaa-mm-jj » par l'API ; le jour doit exister. */
final class DateSaisie
{
    private const array FORMATS = ['!d/m/Y' => '#^\d{2}/\d{2}/\d{4}$#', '!Y-m-d' => '#^\d{4}-\d{2}-\d{2}$#'];

    public static function depuis(string $texte): ?\DateTimeImmutable
    {
        $texte = trim($texte);
        foreach (self::FORMATS as $format => $motif) {
            $date = 1 === preg_match($motif, $texte) ? \DateTimeImmutable::createFromFormat($format, $texte, new \DateTimeZone('Europe/Paris')) : false;
            if (false !== $date && $date->format(ltrim($format, '!')) === $texte) {
                return $date;
            }
        }

        return null;
    }
}
