<?php

declare(strict_types=1);

// Story: US-002

namespace App\Integration\Application;

final readonly class AnomalieVue
{
    public function __construct(public int $ligne, public string $type, public string $message) {}
}
