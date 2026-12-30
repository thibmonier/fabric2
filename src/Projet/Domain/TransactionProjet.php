<?php

declare(strict_types=1);

// Story: US-016

namespace App\Projet\Domain;

/** Port : le travail s'applique en entier ou pas du tout (le recalcul d'un projet est atomique). */
interface TransactionProjet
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
