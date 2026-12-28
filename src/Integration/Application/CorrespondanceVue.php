<?php

declare(strict_types=1);

// Story: US-004

namespace App\Integration\Application;

use App\Integration\Domain\Correspondance;

final readonly class CorrespondanceVue
{
    public function __construct(
        public string $id,
        public string $source,
        public string $type,
        public string $libelleType,
        public string $cleSource,
        public string $idInterne,
        public string $creePar,
        public \DateTimeImmutable $creeLe,
    ) {}

    public static function depuis(Correspondance $correspondance): self
    {
        return new self(
            $correspondance->id,
            $correspondance->source->code,
            $correspondance->typeObjet->value,
            $correspondance->typeObjet->libelle(),
            $correspondance->cleSource,
            $correspondance->idInterne,
            $correspondance->creePar,
            $correspondance->creeLe,
        );
    }
}
