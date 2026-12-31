<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

/** Période de l'écran Finance : les douze derniers mois, l'année civile en cours ou le trimestre civil en cours, toujours jusqu'au mois courant « à date ». */
enum PeriodeFinance: string
{
    case DouzeMois = '12_mois';
    case Annee = 'annee';
    case Trimestre = 'trimestre';

    /** @throws \InvalidArgumentException valeur hors de la liste fermée (le paramètre vient de l'adresse) */
    public static function depuis(?string $valeur): self
    {
        return null === $valeur || '' === $valeur ? self::DouzeMois : (self::tryFrom($valeur) ?? throw new \InvalidArgumentException('Période inconnue : 12_mois, annee ou trimestre attendus.'));
    }

    public function libelle(): string
    {
        return match ($this) {
            self::DouzeMois => '12 derniers mois',
            self::Annee => 'Année en cours',
            self::Trimestre => 'Trimestre',
        };
    }

    /** Premier jour du premier mois de la période. */
    public function debut(\DateTimeImmutable $aujourdhui): \DateTimeImmutable
    {
        $courant = $aujourdhui->modify('first day of this month')->setTime(0, 0);
        $numero = (int) $courant->format('n');

        return match ($this) {
            self::DouzeMois => $courant->modify('-11 months'),
            self::Annee => $courant->modify('-' . ($numero - 1) . ' months'),
            self::Trimestre => $courant->modify('-' . (($numero - 1) % 3) . ' months'),
        };
    }

    /** @return list<Periode> un mois par élément, du plus ancien au mois courant (évalué à date) */
    public function mois(\DateTimeImmutable $aujourdhui): array
    {
        $mois = [];
        $fin = $aujourdhui->modify('first day of this month')->setTime(0, 0);
        for ($premier = $this->debut($aujourdhui); $premier <= $fin; $premier = $premier->modify('+1 month')) {
            $mois[] = Periode::mois($premier, $aujourdhui);
        }

        return $mois;
    }
}
