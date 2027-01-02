<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Domain\Ia;

/** Une source telle qu'elle part vers l'IA : sa référence courte (N1, R2), son type suggéré et son texte déjà pseudonymisé. */
final readonly class LigneSource
{
    public function __construct(public string $reference, public SourcePreparation $source, public TypeElementPreparation $typeSuggere, public string $texte) {}
}
