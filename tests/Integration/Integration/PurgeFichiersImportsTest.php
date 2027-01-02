<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\PurgerFichiersImportsHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\Source;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\TypeObjet;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// Audit sécurité s9 sur PostgreSQL réel : un fichier brut conservé pour le rejeu est purgé 7 jours après le dépôt (horloge figée au 16/12/2026).
final class PurgeFichiersImportsTest extends KernelTestCase
{
    use ResetDatabase;

    public function testSeulLeFichierDeMoinsDeSeptJoursSurvitALaPurge(): void
    {
        $source = new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'Export CSV de test');
        $this->entityManager()->persist($source);
        $vieux = $this->importAvecFichier($source, '2026-12-01T09:00:00+01:00');
        $recent = $this->importAvecFichier($source, '2026-12-14T09:00:00+01:00');
        $this->entityManager()->flush();
        $this->entityManager()->clear();
        $cheminVieux = (string) $vieux->emplacement;
        $cheminRecent = (string) $recent->emplacement;

        (self::getContainer()->get(PurgerFichiersImportsHandler::class))();

        self::assertFileDoesNotExist($cheminVieux);
        self::assertFileExists($cheminRecent);
        self::assertNull($this->connexion()->fetchOne('SELECT emplacement FROM import WHERE id = ?', [$vieux->id]) ?: null);
        self::assertSame($cheminRecent, $this->connexion()->fetchOne('SELECT emplacement FROM import WHERE id = ?', [$recent->id]));
        unlink($cheminRecent);
    }

    private function importAvecFichier(Source $source, string $recuLe): Import
    {
        $temporaire = tempnam(sys_get_temp_dir(), 'purge');
        file_put_contents((string) $temporaire, "a;b\n1;2\n");
        $import = Import::recevoir(Uuid::v7()->toRfc4122(), $source, TypeObjet::Temps, new \DateTimeImmutable($recuLe));
        $import->conserverFichier(self::getContainer()->get(StockageFichiers::class)->conserver((string) $temporaire));
        $import->appliquer(1, new \DateTimeImmutable($recuLe));
        unlink((string) $temporaire);
        $this->entityManager()->persist($import);

        return $import;
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }

    private function entityManager(): EntityManagerInterface
    {
        return self::getContainer()->get(EntityManagerInterface::class);
    }
}
