<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilsIntercontrat;
use App\Statistiques\Domain\SeuilsIntercontratRepository;

final readonly class SeuilsIntercontratEnMemoire implements SeuilsIntercontratRepository
{
    public function __construct(private string $orange = '10', private string $rouge = '15') {}

    public function seuils(): SeuilsIntercontrat
    {
        return new SeuilsIntercontrat(Quantite::depuis($this->orange), Quantite::depuis($this->rouge));
    }
}
