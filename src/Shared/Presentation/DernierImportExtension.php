<?php

declare(strict_types=1);

// Story: US-038

namespace App\Shared\Presentation;

use App\Shared\Application\DernierImport;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** `dernier_import()` : l'heure du dernier import appliqué, pour la mention de fraîcheur de l'en-tête. */
final class DernierImportExtension extends AbstractExtension
{
    public function __construct(private readonly DernierImport $dernierImport) {}

    public function getFunctions(): array
    {
        return [new TwigFunction('dernier_import', $this->dernierImport->termineLe(...))];
    }
}
