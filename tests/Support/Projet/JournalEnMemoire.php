<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\JournalAlertes;

/** Journal du contrôle des alertes en mémoire : échecs d'évaluation (projet, classe de l'exception) et retards constatés (heures). */
final class JournalEnMemoire implements JournalAlertes
{
    /** @var list<array{string, string}> */
    public array $echecs = [];
    /** @var list<?int> */
    public array $retards = [];

    /** @var list<string> */
    public array $santesPerdues = [];

    public function santeNonEnregistree(string $projetId): void
    {
        $this->santesPerdues[] = $projetId;
    }

    public function evaluationEnEchec(string $projetId, string $exception): void
    {
        $this->echecs[] = [$projetId, $exception];
    }

    public function controleEnRetard(?int $heures): void
    {
        $this->retards[] = $heures;
    }
}
