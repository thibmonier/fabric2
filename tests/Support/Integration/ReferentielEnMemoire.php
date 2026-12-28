<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\ObjetInterne;
use App\Integration\Domain\ReferentielInterne;
use App\Integration\Domain\TypeObjet;

final class ReferentielEnMemoire implements ReferentielInterne
{
    /** @param array<string, list<string>> $ids type => identifiants existants */
    public function __construct(public array $ids = []) {}

    public function existe(TypeObjet $type, string $id): bool
    {
        return \in_array($id, $this->ids[$type->value] ?? [], true);
    }

    public function proposer(TypeObjet $type, int $limite): array
    {
        return array_map(static fn(string $id): ObjetInterne => new ObjetInterne($id, 'Objet ' . $id), \array_slice($this->ids[$type->value] ?? [], 0, $limite));
    }
}
