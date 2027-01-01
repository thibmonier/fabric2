<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use Psr\Log\AbstractLogger;

/** Journal PSR-3 en mémoire : niveau, message et contexte de chaque ligne. */
final class JournalPsrEnMemoire extends AbstractLogger
{
    /** @var list<array{string, string, array<mixed>}> */
    public array $lignes = [];

    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        $this->lignes[] = [\is_string($level) ? $level : '', (string) $message, $context];
    }
}
