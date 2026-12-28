<?php

declare(strict_types=1);

// Story: US-036

namespace App\Integration\Presentation\Web;

use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * Statut d'un import en pastille (icône + texte, jamais la couleur seule) : Appliqué = sous contrôle, Rejeté = critique ;
 * les états d'attente (reçu, validé, déjà appliqué) n'ont pas de jugement et restent en pastille neutre, comme dans la maquette.
 */
#[AsTwigComponent('BadgeImport', template: 'components/BadgeImport.html.twig')]
final class BadgeImport
{
    public string $statut = '';

    public string $libelle = '';

    /** État du composant Badge, ou null pour la pastille neutre. */
    public function etat(): ?string
    {
        return match ($this->statut) {
            'applique' => 'sous_controle',
            'rejete' => 'critique',
            default => null,
        };
    }
}
