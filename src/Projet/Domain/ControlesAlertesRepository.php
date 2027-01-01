<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Domain;

interface ControlesAlertesRepository
{
    public function identifiantSuivant(): string;

    public function enregistrer(ControleAlertes $controle): void;

    /** Le plus récent, quel que soit son résultat. */
    public function dernier(): ?ControleAlertes;

    /** Le plus récent de résultat `reussi` : seul celui-ci compte pour la surveillance. */
    public function dernierReussi(): ?ControleAlertes;
}
