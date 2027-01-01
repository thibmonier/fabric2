<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Domain;

interface SeuilDeriveRepository
{
    public function seuils(): SeuilsDerive;
}
