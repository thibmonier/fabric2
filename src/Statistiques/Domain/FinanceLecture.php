<?php

declare(strict_types=1);

// Story: US-048

namespace App\Statistiques\Domain;

interface FinanceLecture
{
    /** Les mois de la période, les projets sous contrat, le retard de facturation et les personnes, tous filtrés par client et type. */
    public function lire(FiltresFinance $filtres, \DateTimeImmutable $aujourdhui): DonneesFinance;

    /** Le seul retard de facturation (nombre, total, plus ancienne échéance) : le chiffre que lisent l'écran Finance et l'accueil du directeur. */
    public function retard(FiltresFinance $filtres, \DateTimeImmutable $aujourdhui): RetardFacturation;

    /** @return list<string> codes des chefs de projet, triés (options du filtre) */
    public function chefsDeProjet(): array;

    /** @return list<ClientFinance> par nom */
    public function clients(): array;
}
