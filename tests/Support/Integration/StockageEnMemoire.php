<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\StockageFichiers;

final class StockageEnMemoire implements StockageFichiers
{
    /** @var list<string> */
    public array $conserves = [];
    /** @var list<string> */
    public array $supprimes = [];

    /** @var array<string, string> chemin temporaire => contenu (l'empreinte en dépend) */
    public array $contenus = [];

    public function empreinte(string $chemin): string
    {
        return hash('sha256', $this->contenus[$chemin] ?? $chemin);
    }

    public function conserver(string $cheminTemporaire): string
    {
        return $this->conserves[] = '/stock/' . \count($this->conserves) . '.csv';
    }

    public function supprimer(string $emplacement): void
    {
        $this->supprimes[] = $emplacement;
    }
}
