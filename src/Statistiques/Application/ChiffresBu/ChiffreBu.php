<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Application\ChiffresBu;

use App\Statistiques\Domain\NiveauCible;
use App\Statistiques\Domain\Quantite;

/** Un chiffre du mois avec sa cible, son niveau, sa tendance et la fraîcheur de sa source. `masque` porte le motif quand les coûts sont cachés. */
final readonly class ChiffreBu
{
    /**
     * @param list<PointChiffre> $tendance
     * @param list<Operande>     $operandes
     */
    public function __construct(
        public string $code,
        public string $libelle,
        public string $unite,
        public string $formule,
        public ?Quantite $valeur,
        public ?Quantite $cibleMin,
        public ?Quantite $cibleMax,
        public ?NiveauCible $niveau,
        public ?string $masque,
        public ?\DateTimeImmutable $fraicheur,
        public array $tendance,
        public array $operandes = [],
        public ?SousLigne $sousLigne = null,
    ) {}

    /** Faux quand le chiffre est « non disponible » : source non importée sur le mois, ou masqué. */
    public function disponible(): bool
    {
        return null !== $this->valeur;
    }
}
