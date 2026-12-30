<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use App\Projet\Domain\TransactionProjet;

/** Pas de base en test unitaire : le travail s'exécute tel quel. */
final class TransactionDirecte implements TransactionProjet
{
    public function dans(callable $travail): mixed
    {
        return $travail();
    }
}
