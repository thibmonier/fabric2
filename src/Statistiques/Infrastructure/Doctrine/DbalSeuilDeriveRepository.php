<?php

declare(strict_types=1);

// Story: US-057

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Shared\Domain\Horloge;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SeuilDeriveRepository;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Seuil rouge de la dérive de budget dans la table `seuil` : la ligne la plus récente dont `valide_depuis` est passée. */
#[AsAlias(SeuilDeriveRepository::class)]
final readonly class DbalSeuilDeriveRepository implements SeuilDeriveRepository
{
    public function __construct(private Connection $connexion, private Horloge $horloge) {}

    public function rouge(): Quantite
    {
        $valeur = $this->connexion->fetchOne(
            "SELECT valeur::text FROM seuil WHERE regle = 'derive_budget' AND niveau = 'rouge' AND valide_depuis <= CAST(:maintenant AS timestamptz) ORDER BY valide_depuis DESC LIMIT 1",
            ['maintenant' => $this->horloge->maintenant()->format(\DATE_ATOM)],
        );

        // Sans ligne en base (seuils effacés), la valeur de la maquette s'applique : jamais un graphique sans seuil.
        return Quantite::depuis(\is_string($valeur) ? $valeur : '10');
    }
}
