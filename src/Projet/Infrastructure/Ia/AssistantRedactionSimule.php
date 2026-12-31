<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\AssistantRedaction;
use App\Projet\Domain\Ia\ConsigneSynthese;

/**
 * Adaptateur par défaut (dev, test, demo) : texte déterministe construit sans appel externe.
 * Garde la dernière consigne reçue pour que les tests vérifient ce qui serait envoyé.
 */
final class AssistantRedactionSimule implements AssistantRedaction
{
    public ?ConsigneSynthese $derniereConsigne = null;

    public function proposer(ConsigneSynthese $consigne): string
    {
        $this->derniereConsigne = $consigne;
        $statut = mb_strtolower(explode("\n", $consigne->donnees)[0]);

        return \sprintf('Proposition simulée : %s. Les points de vigilance sont détaillés axe par axe ; à relire et compléter avant publication.', str_replace('statut global : ', 'statut global ', $statut));
    }
}
