<?php

declare(strict_types=1);

// Story: US-056

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\IdentifiantsProjets;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(IdentifiantsProjets::class)]
final readonly class DbalIdentifiantsProjets implements IdentifiantsProjets
{
    public function __construct(private Connection $connexion) {}

    public function tous(): array
    {
        return array_values(array_filter($this->connexion->fetchFirstColumn('SELECT id FROM projet ORDER BY id'), \is_string(...)));
    }
}
