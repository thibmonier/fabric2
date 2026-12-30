<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Domain;

interface SeuilsIntercontratRepository
{
    public function seuils(): SeuilsIntercontrat;
}
