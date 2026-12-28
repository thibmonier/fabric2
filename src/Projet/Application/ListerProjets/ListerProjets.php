<?php

declare(strict_types=1);

// Story: US-003

namespace App\Projet\Application\ListerProjets;

use App\Projet\Domain\ColonneTri;

final readonly class ListerProjets
{
    public function __construct(public ColonneTri $tri = ColonneTri::Derive, public bool $descendant = true, public ?string $recherche = null) {}
}
