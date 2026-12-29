<?php

declare(strict_types=1);

// Story: US-013

namespace App\Projet\Infrastructure\Doctrine;

use App\Projet\Domain\Jalon;
use App\Projet\Domain\JalonRepository;
use Doctrine\DBAL\Connection;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AsAlias(JalonRepository::class)]
#[AutoconfigureTag('app.table_dbal', ['table' => 'jalon'])]
final readonly class DbalJalonRepository implements JalonRepository
{
    public function __construct(private Connection $connexion) {}

    public function prochain(string $projetId, \DateTimeImmutable $depuis): ?Jalon
    {
        $ligne = $this->connexion->fetchAssociative(
            'SELECT id, projet_id, libelle, date_prevue, date_precedente FROM jalon WHERE projet_id = :projet AND date_prevue >= :depuis ORDER BY date_prevue, id LIMIT 1',
            ['projet' => $projetId, 'depuis' => $depuis->format('Y-m-d')],
        );
        if (false === $ligne) {
            return null;
        }

        return new Jalon(
            self::texte($ligne['id']),
            self::texte($ligne['projet_id']),
            self::texte($ligne['libelle']),
            new \DateTimeImmutable(self::texte($ligne['date_prevue'])),
            null === $ligne['date_precedente'] ? null : new \DateTimeImmutable(self::texte($ligne['date_precedente'])),
        );
    }

    public function deplacer(Jalon $jalon, \DateTimeImmutable $nouvelleDate): void
    {
        $this->connexion->executeStatement('UPDATE jalon SET date_precedente = date_prevue, date_prevue = :nouvelle WHERE id = :id', ['nouvelle' => $nouvelleDate->format('Y-m-d'), 'id' => $jalon->id]);
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Colonne de texte attendue.');
    }
}
