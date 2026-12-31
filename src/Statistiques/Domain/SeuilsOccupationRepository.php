<?php

declare(strict_types=1);

// Story: US-046

namespace App\Statistiques\Domain;

interface SeuilsOccupationRepository
{
    public function seuils(): SeuilsOccupation;
}
