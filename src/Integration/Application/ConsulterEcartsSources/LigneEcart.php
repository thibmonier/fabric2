<?php

declare(strict_types=1);

// Story: US-069

namespace App\Integration\Application\ConsulterEcartsSources;

use App\Integration\Domain\CelluleSources;
use App\Integration\Domain\EcartEntreSources;

/** Une ligne d'écart : qui, quel projet, quelle semaine, et les deux valeurs en centièmes de jour. */
final readonly class LigneEcart
{
    public function __construct(
        public string $personneId,
        public string $personne,
        public string $projetId,
        public string $projet,
        public \DateTimeImmutable $semaine,
        public int $planifie,
        public int $saisi,
    ) {}

    public static function depuis(CelluleSources $cellule, EcartEntreSources $ecart): self
    {
        return new self($cellule->collaborateurId, $cellule->personne, $cellule->projetId, $cellule->projet, $ecart->semaine, $ecart->planifie, $ecart->saisi);
    }

    public function ecart(): int
    {
        return abs($this->planifie - $this->saisi);
    }
}
