<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\Correspondance;
use App\Integration\Domain\CorrespondanceRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;

final class CorrespondancesEnMemoire implements CorrespondanceRepository
{
    /** @var array<string, Correspondance> */
    public array $correspondances = [];

    public function prochaineIdentite(): string
    {
        return 'cor-' . (\count($this->correspondances) + 1);
    }

    public function parCle(Source $source, TypeObjet $type, string $cleSource): ?Correspondance
    {
        foreach ($this->correspondances as $correspondance) {
            if ($correspondance->source->id === $source->id && $correspondance->typeObjet === $type && $correspondance->cleSource === $cleSource) {
                return $correspondance;
            }
        }

        return null;
    }

    public function enregistrer(Correspondance $correspondance): void
    {
        $this->correspondances[$correspondance->id] = $correspondance;
    }

    public function toutes(): array
    {
        return array_values($this->correspondances);
    }
}
