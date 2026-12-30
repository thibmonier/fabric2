<?php

declare(strict_types=1);

// Story: US-020

namespace App\Statistiques\Domain;

interface CiblesBuRepository
{
    public function cibles(): CiblesBu;
}
