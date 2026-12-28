<?php

declare(strict_types=1);

namespace App\Tests\Support\Integration;

use App\Integration\Domain\Transaction;

final class TransactionEnMemoire implements Transaction
{
    public int $executions = 0;

    public function dans(callable $travail): mixed
    {
        ++$this->executions;

        return $travail();
    }
}
