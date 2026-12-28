<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\Source;
use App\Integration\Domain\SourceRepository;

final readonly class SourcesEnMemoire implements SourceRepository
{
    public Source $source;

    public function __construct()
    {
        $this->source = new Source('src-1', 'csv_everwin', 'CSV Everwin');
    }

    public function parCode(string $code): ?Source
    {
        return $code === $this->source->code ? $this->source : null;
    }

    public function toutes(): array
    {
        return [$this->source];
    }
}
