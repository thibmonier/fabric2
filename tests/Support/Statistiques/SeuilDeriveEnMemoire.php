<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilDeriveRepository;
use App\Statistiques\Domain\SeuilsDerive;

final readonly class SeuilDeriveEnMemoire implements SeuilDeriveRepository
{
    public function seuils(): SeuilsDerive
    {
        return new SeuilsDerive(Quantite::depuis('5'), Quantite::depuis('10'));
    }
}
