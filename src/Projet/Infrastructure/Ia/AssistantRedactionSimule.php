<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\AssistantPreparation;
use App\Projet\Domain\Ia\AssistantRedaction;
use App\Projet\Domain\Ia\ConsignePreparationPoint;
use App\Projet\Domain\Ia\ConsigneSynthese;
use App\Projet\Domain\Ia\PreparationPoint;

/**
 * Adaptateur par défaut (dev, test, demo) : texte déterministe construit sans appel externe.
 * Garde la dernière consigne reçue pour que les tests vérifient ce qui serait envoyé.
 */
final class AssistantRedactionSimule implements AssistantRedaction, AssistantPreparation
{
    public ?ConsigneSynthese $derniereConsigne = null;
    public ?ConsignePreparationPoint $derniereConsignePreparation = null;

    public function proposer(ConsigneSynthese $consigne): string
    {
        $this->derniereConsigne = $consigne;
        $statut = mb_strtolower(explode("\n", $consigne->donnees)[0]);

        return \sprintf('Proposition simulée : %s. Les points de vigilance sont détaillés axe par axe ; à relire et compléter avant publication.', str_replace('statut global : ', 'statut global ', $statut));
    }

    /** Un élément par source reçue (dix au plus), du type suggéré : aucun appel externe, donc déterministe. */
    public function preparer(ConsignePreparationPoint $consigne): string
    {
        $this->derniereConsignePreparation = $consigne;
        $elements = array_map(
            static fn($ligne): array => ['type' => $ligne->typeSuggere->value, 'texte' => 'À examiner ' . $ligne->texte, 'source' => $ligne->reference],
            \array_slice($consigne->lignes, 0, PreparationPoint::ELEMENTS_MAX),
        );

        return json_encode($elements, \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE);
    }

    public function simulation(): bool
    {
        return true;
    }
}
