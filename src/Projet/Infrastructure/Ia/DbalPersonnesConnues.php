<?php

declare(strict_types=1);

// Story: US-025

namespace App\Projet\Infrastructure\Ia;

use App\Projet\Domain\Ia\PersonnesConnues;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/**
 * Tous les collaborateurs du référentiel, pas seulement ceux du projet : un nom cité à tort reste pseudonymisé.
 * shortcut: lecture directe de la table collaborateur (Integration), à passer par un port de lecture du module quand il en exposera un.
 */
#[AsAlias(PersonnesConnues::class)]
final readonly class DbalPersonnesConnues implements PersonnesConnues
{
    public function __construct(private Connection $connexion) {}

    public function noms(): array
    {
        /** @var array<string, string> $noms */
        $noms = $this->connexion->fetchAllKeyValue('SELECT nom_affiche, code FROM collaborateur');

        return $noms;
    }
}
