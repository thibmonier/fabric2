<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

interface ProjetsDashboardLecture
{
    /** Les projets actifs (fin prévue non passée) filtrés, avec santé, faits, coûts et prochain jalon, par nom. */
    public function lire(FiltresProjets $filtres, \DateTimeImmutable $aujourdhui): DonneesProjets;

    /** @return list<ClientFinance> par nom */
    public function clients(): array;

    /** @return list<string> codes des chefs de projet, par ordre alphabétique */
    public function chefsDeProjet(): array;
}
