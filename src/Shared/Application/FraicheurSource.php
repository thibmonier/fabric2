<?php

declare(strict_types=1);

// Story: US-023, US-068

namespace App\Shared\Application;

use App\Shared\Domain\RaisonIndisponibilite;

/**
 * Fraîcheur d'une source : date du dernier import appliqué (jamais un import rejeté), `null` si aucun n'a abouti.
 * Indisponible (US-068, FR-055) : `raison` dit pourquoi ; la dernière valeur connue reste `derniereLe`, jamais recalculée.
 */
final readonly class FraicheurSource
{
    public function __construct(
        public string $code,
        public string $libelle,
        public ?\DateTimeImmutable $derniereLe,
        public bool $ancienne,
        public bool $disponible = true,
        public ?RaisonIndisponibilite $raison = null,
        public ?int $seuilHeuresOuvrees = null,
    ) {}

    /** La dernière valeur connue : celle du dernier import appliqué, gardée telle quelle quand la source est indisponible. */
    public function derniereValeurConnue(): ?\DateTimeImmutable
    {
        return $this->derniereLe;
    }

    public function aucunImport(): bool
    {
        return !$this->derniereLe instanceof \DateTimeImmutable;
    }
}
