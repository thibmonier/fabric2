<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Domain\Ia;

/** Port : prépare le point CP / DP à partir de sources référencées ; même fournisseur, même plafond que la synthèse (US-025). */
interface AssistantPreparation
{
    /**
     * @return string la réponse brute (un tableau JSON) : elle n'est jamais crue, PreparationPoint::depuisReponse la valide
     *
     * @throws FournisseurIndisponible
     */
    public function preparer(ConsignePreparationPoint $consigne): string;

    /** Vrai pour l'adaptateur simulé : l'écran affiche alors « Simulation ». */
    public function simulation(): bool;
}
