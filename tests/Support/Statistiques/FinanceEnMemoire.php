<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\ClientFinance;
use App\Statistiques\Domain\DonneesFinance;
use App\Statistiques\Domain\FiltresFinance;
use App\Statistiques\Domain\FinanceLecture;
use App\Statistiques\Domain\RetardFacturation;

/** Lecture de la finance déclarée par le test : les mêmes données quels que soient les filtres, qui sont retenus pour être vérifiés. */
final class FinanceEnMemoire implements FinanceLecture
{
    public ?FiltresFinance $derniersFiltres = null;
    public ?\DateTimeImmutable $dernierJour = null;

    /** @param list<ClientFinance> $clients */
    public function __construct(private readonly DonneesFinance $donnees, private readonly array $clients = []) {}

    public function lire(FiltresFinance $filtres, \DateTimeImmutable $aujourdhui): DonneesFinance
    {
        $this->derniersFiltres = $filtres;
        $this->dernierJour = $aujourdhui;

        return $this->donnees;
    }

    public function retard(FiltresFinance $filtres, \DateTimeImmutable $aujourdhui): RetardFacturation
    {
        $this->derniersFiltres = $filtres;
        $this->dernierJour = $aujourdhui;

        return $this->donnees->retard;
    }

    public function chefsDeProjet(): array
    {
        return ['alex-cp', 'camille-cp'];
    }

    public function clients(): array
    {
        return $this->clients;
    }
}
