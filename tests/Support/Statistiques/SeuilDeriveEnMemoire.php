<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilDeriveRepository;

final readonly class SeuilDeriveEnMemoire implements SeuilDeriveRepository
{
    public function rouge(): Quantite
    {
        return Quantite::depuis('10');
    }
}
