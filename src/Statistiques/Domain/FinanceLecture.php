<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

interface FinanceLecture
{
    /** Les mois de la période, les projets sous contrat, le retard de facturation et les personnes, tous filtrés par client et type. */
    public function lire(FiltresFinance $filtres, \DateTimeImmutable $aujourdhui): DonneesFinance;

    /** @return list<string> codes des chefs de projet, triés (options du filtre) */
    public function chefsDeProjet(): array;

    /** @return list<ClientFinance> par nom */
    public function clients(): array;
}
