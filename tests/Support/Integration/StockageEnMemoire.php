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

    public function conserver(string $cheminTemporaire): string
    {
        return $this->conserves[] = '/stock/' . \count($this->conserves) . '.csv';
    }

    public function supprimer(string $emplacement): void
    {
        $this->supprimes[] = $emplacement;
    }
}
