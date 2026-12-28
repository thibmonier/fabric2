<?php

declare(strict_types=1);

namespace App\Tests\Support\Statistiques;

use App\Acces\Domain\PolitiqueMasquage;
use App\Acces\Domain\Role;
use App\Shared\Application\MasquageCouts;

/** La vraie politique de masquage, pour un rôle fixé : les tests de déduction ne simulent pas la règle, ils l'exécutent. */
final readonly class MasquageEnMemoire implements MasquageCouts
{
    public function __construct(private Role $role, private PolitiqueMasquage $politique = new PolitiqueMasquage(3)) {}

    public function raison(int $personnes): ?string
    {
        return $this->politique->evaluer($this->role, $personnes)->raison;
    }
}
