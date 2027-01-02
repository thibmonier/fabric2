<?php

declare(strict_types=1);

// Story: US-046, US-053

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilsOccupation;
use App\Statistiques\Domain\SeuilsOccupationRepository;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Seuils historisés de la table `seuil` : la ligne la plus récente dont `valide_depuis` est passée. */
#[AsAlias(SeuilsOccupationRepository::class)]
final readonly class DbalSeuilsOccupationRepository implements SeuilsOccupationRepository
{
    public function __construct(private Connection $connexion, private Horloge $horloge) {}

    public function seuils(): SeuilsOccupation
    {
        /** @var array<string, string> $valeurs */
        $valeurs = $this->connexion->fetchAllKeyValue(
            "SELECT DISTINCT ON (regle) regle, valeur::text FROM seuil WHERE niveau = 'cible' AND regle IN ('occupation_sous_charge', 'occupation_surcharge') AND valide_depuis <= CAST(:maintenant AS timestamptz) ORDER BY regle, valide_depuis DESC",
            ['maintenant' => $this->horloge->maintenant()->format(\DATE_ATOM)],
        );

        // Sans ligne en base (seuils effacés), les valeurs de la maquette s'appliquent : jamais un écran sans seuil.
        return new SeuilsOccupation(Quantite::depuis($valeurs['occupation_sous_charge'] ?? '80'), Quantite::depuis($valeurs['occupation_surcharge'] ?? '100'));
    }
}
