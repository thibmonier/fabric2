<?php

declare(strict_types=1);

// Story: US-070

namespace App\Projet\Domain\Ia;

/** Un élément proposé : la source n'est pas facultative, un élément sans source ne peut pas exister. */
final readonly class ElementPreparation
{
    public function __construct(public TypeElementPreparation $type, public string $texte, public SourcePreparation $source) {}
}
