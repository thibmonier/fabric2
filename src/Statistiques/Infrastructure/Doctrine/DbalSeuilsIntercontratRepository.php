<?php

declare(strict_types=1);

// Story: US-019

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\NiveauIntercontrat;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilsIntercontrat;
use App\Statistiques\Domain\SeuilsIntercontratRepository;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsAlias(SeuilsIntercontratRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'seuil_intercontrat'])]
final readonly class DbalSeuilsIntercontratRepository implements SeuilsIntercontratRepository
{
    public function __construct(private Connection $connexion) {}

    public function seuils(): SeuilsIntercontrat
    {
        /** @var array<string, string> $pourcentages */
        $pourcentages = $this->connexion->fetchAllKeyValue('SELECT niveau, pourcentage FROM seuil_intercontrat');

        // Sans ligne en base (seuils effacés), les valeurs du CDC § 10 s'appliquent : jamais d'alerte muette.
        return new SeuilsIntercontrat(
            Quantite::depuis($pourcentages[NiveauIntercontrat::Orange->value] ?? '10'),
            Quantite::depuis($pourcentages[NiveauIntercontrat::Rouge->value] ?? '15'),
        );
    }
}
