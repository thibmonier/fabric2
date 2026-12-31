<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Application\ConsulterRessources;

use App\Statistiques\Domain\Quantite;

/** Une semaine de l'horizon : capacité (congés déduits) et charge ferme et provisoire, en jours, de toutes les personnes facturables. */
final readonly class SemaineRessources
{
    private const int JOURS_PAR_PERSONNE = 5;

    public function __construct(public \DateTimeImmutable $debut, public int $numero, public Quantite $capacite, public Quantite $ferme, public Quantite $provisoire) {}

    /** Capacité moins charge : positif = activité manquante, négatif = surcharge globale. */
    public function ecart(): Quantite
    {
        return $this->capacite->moins($this->ferme)->moins($this->provisoire);
    }

    /** L'écart en personnes (5 jours par personne), arrondi à l'entier le plus proche, comme le titre de la maquette. */
    public function ecartEnPersonnes(): int
    {
        return self::enPersonnes($this->ecart());
    }

    public static function enPersonnes(Quantite $jours): int
    {
        $centiemes = $jours->centiemes();

        return intdiv(2 * $centiemes + ($centiemes < 0 ? -1 : 1) * self::JOURS_PAR_PERSONNE * 100, 2 * self::JOURS_PAR_PERSONNE * 100);
    }
}
