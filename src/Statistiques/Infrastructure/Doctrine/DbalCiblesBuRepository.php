<?php

declare(strict_types=1);

// Story: US-020, US-053

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\CiblesBu;
use App\Statistiques\Domain\CiblesBuRepository;
use App\Statistiques\Domain\Quantite;
use App\Shared\Domain\Horloge;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Cibles historisées de la table `seuil` : pour chaque règle, la ligne la plus récente dont `valide_depuis` est passée. Aucune cible en dur. */
#[AsAlias(CiblesBuRepository::class)]
final readonly class DbalCiblesBuRepository implements CiblesBuRepository
{
    public function __construct(private Connection $connexion, private Horloge $horloge) {}

    public function cibles(): CiblesBu
    {
        /** @var array<string, string> $valeurs */
        $valeurs = $this->connexion->fetchAllKeyValue(
            "SELECT DISTINCT ON (regle) regle, valeur::text FROM seuil WHERE niveau = 'cible' AND regle IN ('tace_cible', 'ca_produit_min', 'ca_produit_max') AND valide_depuis <= CAST(:maintenant AS timestamptz) ORDER BY regle, valide_depuis DESC",
            ['maintenant' => $this->horloge->maintenant()->format(\DATE_ATOM)],
        );

        return new CiblesBu(self::quantite($valeurs['tace_cible'] ?? null), self::quantite($valeurs['ca_produit_min'] ?? null), self::quantite($valeurs['ca_produit_max'] ?? null));
    }

    private static function quantite(?string $valeur): ?Quantite
    {
        return null === $valeur ? null : Quantite::depuis($valeur);
    }
}
