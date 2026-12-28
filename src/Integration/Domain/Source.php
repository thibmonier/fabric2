<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Domain;

/** Origine des données (csv_everwin, csv_float…). Sert de portée à `cle_source`. */
final readonly class Source
{
    public function __construct(public string $id, public string $code, public string $libelle) {}
}
