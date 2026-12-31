<?php

declare(strict_types=1);

// Story: US-046, US-047

namespace App\Shared\Presentation;

use App\Shared\Domain\LibelleProfil;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** Filtre `libelle_profil` : « dev_back » s'affiche « Dév. back ». */
final class ProfilExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('libelle_profil', LibelleProfil::de(...))];
    }
}
