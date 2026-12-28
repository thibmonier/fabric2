<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;

final class EcritureEnregistree implements EcritureDonnees
{
    /** @var list<list<LigneImport>> */
    public array $paquets = [];
    /** @var list<ProblemeLigne> */
    public array $problemes = [];

    public function appliquer(Source $source, TypeObjet $type, array $lignes): array
    {
        $this->paquets[] = $lignes;

        return $this->problemes;
    }
}
