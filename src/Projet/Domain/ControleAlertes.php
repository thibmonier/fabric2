<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Domain;

/** Un contrôle périodique des alertes : début, fin, projets évalués avec succès, échecs et résultat. */
final readonly class ControleAlertes
{
    public function __construct(
        public string $id,
        public \DateTimeImmutable $demarreLe,
        public \DateTimeImmutable $termineLe,
        public int $projetsEvalues,
        public int $echecs,
        public ResultatControle $resultat,
    ) {}
}
