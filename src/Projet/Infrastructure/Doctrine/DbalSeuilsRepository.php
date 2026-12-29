<?php

declare(strict_types=1);

// Story: US-009

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\NiveauAlerte;
use App\Projet\Domain\RegleEcheanceNonFacturee;
use App\Projet\Domain\SeuilsEcheance;
use App\Projet\Domain\SeuilsRepository;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsAlias(SeuilsRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'seuil'])]
final readonly class DbalSeuilsRepository implements SeuilsRepository
{
    public function __construct(private Connection $connexion) {}

    public function echeanceNonFacturee(): SeuilsEcheance
    {
        /** @var array<string, int|string> $jours */
        $jours = $this->connexion->fetchAllKeyValue('SELECT niveau, jours FROM seuil WHERE regle = :regle', ['regle' => RegleEcheanceNonFacturee::CODE]);

        // Sans ligne en base (seuils effacés), les valeurs du CDC § 10 s'appliquent : jamais d'alerte muette.
        return new SeuilsEcheance((int) ($jours[NiveauAlerte::Orange->value] ?? 5), (int) ($jours[NiveauAlerte::Rouge->value] ?? 15));
    }
}
