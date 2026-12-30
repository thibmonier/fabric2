<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

/** Un mois évalué « à date » : du 1er au dernier jour du mois, ou à aujourd'hui pour le mois en cours. Jours ouvrés = lundi à vendredi (fériés non retirés). */
final readonly class Periode
{
    private function __construct(public \DateTimeImmutable $debut, public \DateTimeImmutable $fin, public int $joursOuvres, public int $joursOuvresDuMois) {}

    public static function mois(\DateTimeImmutable $premierJour, \DateTimeImmutable $aujourdhui): self
    {
        $debut = $premierJour->modify('first day of this month')->setTime(0, 0);
        $finDuMois = $debut->modify('last day of this month');
        $jour = $aujourdhui->setTime(0, 0);
        $fin = $jour < $finDuMois ? $jour : $finDuMois;

        return new self($debut, $fin, self::ouvres($debut, $fin), self::ouvres($debut, $finDuMois));
    }

    private static function ouvres(\DateTimeImmutable $debut, \DateTimeImmutable $fin): int
    {
        $ouvres = 0;
        for ($courant = $debut; $courant <= $fin; $courant = $courant->modify('+1 day')) {
            $ouvres += (int) $courant->format('N') < 6 ? 1 : 0;
        }

        return $ouvres;
    }

    /** Identifiant AAAA-MM du mois. */
    public function cle(): string
    {
        return $this->debut->format('Y-m');
    }
}
