<?php

declare(strict_types=1);

// Story: US-005

namespace App\Integration\Domain;

/** Port : tout ce que fait le travail réussit ensemble ou est annulé ensemble. */
interface Transaction
{
    /**
     * @template T
     *
     * @param callable(): T $travail
     *
     * @return T
     */
    public function dans(callable $travail): mixed;
}
