<?php

declare(strict_types=1);

// Story: US-013

namespace App\Projet\Domain;

/** Le jalon tel que le point l'a constaté : date retenue, confiance de 1 à 5 et dérive en jours depuis la semaine précédente. */
final readonly class SuiviJalon
{
    public const int CONFIANCE_MIN = 1;
    public const int CONFIANCE_MAX = 5;

    public function __construct(
        public string $jalonId,
        public string $libelle,
        public \DateTimeImmutable $date,
        public int $confiance,
        public int $deriveJours,
    ) {}

    /**
     * La dérive se mesure depuis le point précédent s'il suivait le même jalon (sinon 0) : positive quand le jalon recule.
     *
     * @throws PointHebdoInvalide confiance hors de 1 à 5
     */
    public static function constater(Jalon $jalon, \DateTimeImmutable $dateRetenue, ?self $precedent, int $confiance): self
    {
        if ($confiance < self::CONFIANCE_MIN || $confiance > self::CONFIANCE_MAX) {
            throw new PointHebdoInvalide('confianceJalon', \sprintf('La confiance va de %d (très faible) à %d (très forte).', self::CONFIANCE_MIN, self::CONFIANCE_MAX));
        }
        $derive = $precedent?->jalonId === $jalon->id ? (int) $precedent->date->diff($dateRetenue)->format('%r%a') : 0;

        return new self($jalon->id, $jalon->libelle, $dateRetenue, $confiance, $derive);
    }
}
