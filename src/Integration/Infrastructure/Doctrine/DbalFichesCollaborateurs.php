<?php

declare(strict_types=1);

// Story: US-047

namespace App\Integration\Infrastructure\Doctrine;

use App\Shared\Application\FicheCollaborateur;
use App\Shared\Application\FichesCollaborateurs;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Uid\Uuid;

#[AsAlias(FichesCollaborateurs::class)]
final readonly class DbalFichesCollaborateurs implements FichesCollaborateurs
{
    public function __construct(private Connection $connexion) {}

    public function parIdentifiants(array $identifiants): array
    {
        $valides = array_values(array_filter($identifiants, Uuid::isValid(...)));
        if ([] === $valides) {
            return [];
        }
        $lignes = $this->connexion->fetchAllAssociative('SELECT id, nom_affiche, profil_code FROM collaborateur WHERE id IN (:ids)', ['ids' => $valides], ['ids' => ArrayParameterType::STRING]);
        $fiches = [];
        foreach ($lignes as $ligne) {
            \assert(\is_string($ligne['id']) && \is_string($ligne['nom_affiche']));
            $fiches[$ligne['id']] = new FicheCollaborateur($ligne['nom_affiche'], \is_string($ligne['profil_code']) ? $ligne['profil_code'] : null);
        }

        return $fiches;
    }
}
