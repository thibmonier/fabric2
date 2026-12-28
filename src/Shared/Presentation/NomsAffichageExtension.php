<?php

declare(strict_types=1);

// Story: US-031, US-032

namespace App\Shared\Presentation;

use App\Shared\Application\NomsAffichage;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** `|nom_affichage` : un code de compte affiché par le nom de la personne, le code en repli. */
final class NomsAffichageExtension extends AbstractExtension
{
    public function __construct(private readonly NomsAffichage $noms) {}

    public function getFilters(): array
    {
        return [new TwigFilter('nom_affichage', $this->noms->nom(...))];
    }
}
