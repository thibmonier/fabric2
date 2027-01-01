<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\ClientFinance;
use App\Statistiques\Domain\DonneesProjets;
use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Domain\ProjetsDashboardLecture;

/** Lecture du dashboard Projets déclarée par le test : les mêmes données quels que soient les filtres, qui sont retenus pour être vérifiés. */
final class ProjetsDashboardEnMemoire implements ProjetsDashboardLecture
{
    public ?FiltresProjets $derniersFiltres = null;

    /**
     * @param list<ClientFinance> $clients
     * @param list<string>        $chefs
     */
    public function __construct(private readonly DonneesProjets $donnees, private readonly array $clients = [], private readonly array $chefs = []) {}

    public function lire(FiltresProjets $filtres, \DateTimeImmutable $aujourdhui): DonneesProjets
    {
        $this->derniersFiltres = $filtres;

        return $this->donnees;
    }

    public function clients(): array
    {
        return $this->clients;
    }

    public function chefsDeProjet(): array
    {
        return $this->chefs;
    }
}
