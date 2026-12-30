<?php

declare(strict_types=1);

// Story: US-018

namespace App\Projet\Presentation\Api;

use App\Projet\Application\MargePerdue\MargePerdue;

/** Marge perdue à terminaison cumulée des projets critiques ; `euros` est nul quand aucun projet critique n'a de marge calculable. */
final readonly class MargePerdueApi
{
    public function __construct(public ?string $euros, public int $projets, public int $exclus) {}

    public static function depuis(MargePerdue $m): self
    {
        return new self($m->euros, $m->projets, $m->exclus);
    }
}
