<?php

declare(strict_types=1);

// Story: US-002, US-004

namespace App\Integration\Application;

/** Ce que l'écran de suivi et l'API montrent d'un import. `anomalies` est limité ; `nombreAnomalies` est le total. */
final readonly class SuiviImport
{
    /** @param list<AnomalieVue> $anomalies */
    public function __construct(
        public string $id,
        public string $source,
        public string $type,
        public string $statut,
        public string $libelleStatut,
        public bool $termine,
        public int $lignes,
        public int $nombreAnomalies,
        public array $anomalies,
        public \DateTimeImmutable $recuLe,
        public ?\DateTimeImmutable $appliqueLe,
        public string $codeSource = '',
        public bool $rejouable = false,
        public ?string $nomFichier = null,
        public ?\DateTimeImmutable $donneesAu = null,
    ) {}
}
