<?php

declare(strict_types=1);

// Story: US-038

namespace App\Integration\Infrastructure\Doctrine;

use App\Integration\Domain\StatutImport;
use App\Shared\Application\DernierImport;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(DernierImport::class)]
final readonly class DbalDernierImport implements DernierImport
{
    public function __construct(private Connection $connexion) {}

    public function termineLe(): ?\DateTimeImmutable
    {
        $date = $this->connexion->fetchOne('SELECT MAX(applique_le) FROM import WHERE statut = :statut', ['statut' => StatutImport::Applique->value]);

        return \is_string($date) ? new \DateTimeImmutable($date) : null;
    }
}
