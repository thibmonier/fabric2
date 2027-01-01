<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilDeriveRepository;
use App\Statistiques\Domain\SeuilsDerive;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Seuils orange et rouge de la dérive de budget dans la table `seuil` : pour chaque niveau, la ligne la plus récente dont `valide_depuis` est passée. */
#[AsAlias(SeuilDeriveRepository::class)]
final readonly class DbalSeuilDeriveRepository implements SeuilDeriveRepository
{
    public function __construct(private Connection $connexion, private Horloge $horloge) {}

    public function seuils(): SeuilsDerive
    {
        /** @var array<string, string> $valeurs */
        $valeurs = $this->connexion->fetchAllKeyValue(
            "SELECT DISTINCT ON (niveau) niveau, valeur::text FROM seuil WHERE regle = 'derive_budget' AND niveau IN ('orange', 'rouge') AND valide_depuis <= CAST(:maintenant AS timestamptz) ORDER BY niveau, valide_depuis DESC",
            ['maintenant' => $this->horloge->maintenant()->format(\DATE_ATOM)],
        );

        // Sans ligne en base (seuils effacés), les valeurs de la maquette s'appliquent : jamais un graphique sans seuil.
        return new SeuilsDerive(Quantite::depuis($valeurs['orange'] ?? '5'), Quantite::depuis($valeurs['rouge'] ?? '10'));
    }
}
