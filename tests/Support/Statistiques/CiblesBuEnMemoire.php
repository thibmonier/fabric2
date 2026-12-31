<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Domain\CiblesBuRepository;
use App\Statistiques\Domain\Quantite;

final readonly class CiblesBuEnMemoire implements CiblesBuRepository
{
    public function __construct(private CiblesBu $cibles = new CiblesBu(null, null, null)) {}

    public static function parDefaut(): self
    {
        return new self(new CiblesBu(Quantite::depuis('85'), Quantite::depuis('240000'), Quantite::depuis('320000')));
    }

    public function cibles(): CiblesBu
    {
        return $this->cibles;
    }
}
