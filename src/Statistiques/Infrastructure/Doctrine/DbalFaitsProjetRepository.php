<?php

declare(strict_types=1);

// Story: US-006

namespace App\Statistiques\Infrastructure\Doctrine;

use App\Statistiques\Domain\FaitQuotidienProjet;
use App\Statistiques\Domain\FaitsProjetRepository;
use App\Statistiques\Domain\Quantite;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/** DBAL et non ORM : la clé (projet, jour) porte une date, que l'ORM ne sait pas utiliser en identifiant. */
#[AsAlias(FaitsProjetRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'fait_quotidien_projet'])]
final readonly class DbalFaitsProjetRepository implements FaitsProjetRepository
{
    public function __construct(private Connection $connexion) {}

    public function trouver(string $projetId, \DateTimeImmutable $jour): ?FaitQuotidienProjet
    {
        $ligne = $this->connexion->fetchAssociative(
            'SELECT consomme_jours, raf_jours FROM fait_quotidien_projet WHERE projet_id = :projet AND jour = :jour',
            ['projet' => $projetId, 'jour' => $jour->format('Y-m-d')],
        );
        if (false === $ligne) {
            return null;
        }

        return new FaitQuotidienProjet(
            $projetId,
            $jour,
            Quantite::depuis(self::texte($ligne['consomme_jours'])),
            null === $ligne['raf_jours'] ? null : Quantite::depuis(self::texte($ligne['raf_jours'])),
        );
    }

    public function enregistrer(FaitQuotidienProjet $fait): void
    {
        $this->connexion->executeStatement(
            'INSERT INTO fait_quotidien_projet (projet_id, jour, consomme_jours, raf_jours, statut_calcule) VALUES (:projet, :jour, :consomme, :raf, :statut)
             ON CONFLICT (projet_id, jour) DO UPDATE SET consomme_jours = EXCLUDED.consomme_jours, raf_jours = EXCLUDED.raf_jours, statut_calcule = EXCLUDED.statut_calcule',
            [
                'projet' => $fait->projetId(),
                'jour' => $fait->jour()->format('Y-m-d'),
                'consomme' => $fait->consomme()->enTexte(),
                'raf' => $fait->resteAFaire()?->enTexte(),
                'statut' => $fait->statut()->value,
            ],
        );
    }

    private static function texte(mixed $valeur): string
    {
        return \is_scalar($valeur) ? (string) $valeur : throw new \UnexpectedValueException('Nombre attendu.');
    }
}
