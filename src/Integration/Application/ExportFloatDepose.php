<?php

declare(strict_types=1);

// Story: US-067

namespace App\Integration\Application;

use App\Integration\Domain\ResumeExport;

final readonly class ExportFloatDepose
{
    public function __construct(public ResumeExport $resume, public string $idAffectations, public string $idAbsences) {}
}
