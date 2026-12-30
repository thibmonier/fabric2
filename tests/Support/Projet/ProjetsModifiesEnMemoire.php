<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Shared\Application\ProjetsModifies;

/** Les demandes de recalcul, retenues pour les assertions. */
final class ProjetsModifiesEnMemoire implements ProjetsModifies
{
    /** @var list<string> */
    public array $projets = [];
    public int $tous = 0;

    public function projet(string $projetId): void
    {
        $this->projets[] = $projetId;
    }

    public function tous(): void
    {
        ++$this->tous;
    }
}
