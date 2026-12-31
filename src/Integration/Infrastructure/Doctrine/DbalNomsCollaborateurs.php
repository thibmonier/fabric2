<?php

declare(strict_types=1);

// Story: US-050

namespace App\Integration\Infrastructure\Doctrine;

use App\Shared\Application\NomsCollaborateurs;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** La table collaborateur appartient au module Integration : les autres modules ne la lisent que par le port `NomsCollaborateurs`. */
#[AsAlias(NomsCollaborateurs::class)]
final readonly class DbalNomsCollaborateurs implements NomsCollaborateurs
{
    public function __construct(private Connection $connexion) {}

    public function noms(): array
    {
        /** @var array<string, string> $noms */
        $noms = $this->connexion->fetchAllKeyValue('SELECT nom_affiche, code FROM collaborateur');

        return $noms;
    }
}
