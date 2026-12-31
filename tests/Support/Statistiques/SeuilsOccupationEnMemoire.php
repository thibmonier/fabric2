<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilsOccupation;
use App\Statistiques\Domain\SeuilsOccupationRepository;

final readonly class SeuilsOccupationEnMemoire implements SeuilsOccupationRepository
{
    public function seuils(): SeuilsOccupation
    {
        return new SeuilsOccupation(Quantite::depuis('80'), Quantite::depuis('100'));
    }
}
