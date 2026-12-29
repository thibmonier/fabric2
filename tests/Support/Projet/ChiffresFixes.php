<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\ChiffresImportes;
use App\Projet\Domain\ChiffresProjet;

/** Les chiffres importés d'un projet, fixés par le test. */
final class ChiffresFixes implements ChiffresProjet
{
    public function __construct(public ChiffresImportes $chiffres = new ChiffresImportes('98.00', '12.50', '110.50', '135.00')) {}

    public function duProjet(string $projetId): ChiffresImportes
    {
        return $this->chiffres;
    }
}
