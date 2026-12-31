<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Psr\Log\AbstractLogger;

/** Journal PSR-3 branché sur le middleware de journalisation de DBAL (services_test.yaml) : compte les requêtes SQL exécutées. */
final class CompteurRequetes extends AbstractLogger
{
    private int $nombre = 0;

    public function log(mixed $level, string|\Stringable $message, array $context = []): void
    {
        if (str_starts_with((string) $message, 'Executing')) {
            ++$this->nombre;
        }
    }

    public function remettreAZero(): void
    {
        $this->nombre = 0;
    }

    public function nombre(): int
    {
        return $this->nombre;
    }
}
