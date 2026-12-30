<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Domain;

/**
 * Taux d'intercontrat d'une semaine (CDC § 10) : personnes facturables sans mission ÷ personnes facturables disponibles (congés déduits),
 * en pourcentage au centième. Les personnes non facturables n'entrent dans aucun des deux effectifs : c'est à l'appelant de ne pas les compter.
 */
final readonly class TauxIntercontrat
{
    private function __construct(public Quantite $pourcentage) {}

    /**
     * @return ?self null quand personne n'est disponible : il n'y a alors rien à diviser, jamais un taux inventé
     *
     * @throws \InvalidArgumentException effectif négatif, ou plus de personnes sans mission que de disponibles
     */
    public static function calculer(int $sansMission, int $disponibles): ?self
    {
        if ($sansMission < 0 || $disponibles < 0 || $sansMission > $disponibles) {
            throw new \InvalidArgumentException('Les effectifs d\'intercontrat doivent être positifs, sans mission au plus égal aux disponibles.');
        }
        if (0 === $disponibles) {
            return null;
        }

        return new self(Quantite::depuis(Quantite::depuis((string) $sansMission)->enPourcentDe(Quantite::depuis((string) $disponibles))));
    }

    /** Orange à partir du seuil orange, rouge à partir du seuil rouge (seuils inclus). */
    public function niveau(SeuilsIntercontrat $seuils): NiveauIntercontrat
    {
        return match (true) {
            !$seuils->rouge->plusGrandQue($this->pourcentage) => NiveauIntercontrat::Rouge,
            !$seuils->orange->plusGrandQue($this->pourcentage) => NiveauIntercontrat::Orange,
            default => NiveauIntercontrat::Normal,
        };
    }
}
