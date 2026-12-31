<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Doctrine\DbalFraicheurSources;
use App\Shared\Application\FraicheurSource;
use App\Tests\Support\Integration\HorlogeFixe;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-023 CA-1 à CA-5 : date du dernier import APPLIQUÉ par source (PostgreSQL réel), ancienneté lue dans `seuil`.
final class FraicheurSourcesTest extends KernelTestCase
{
    use ResetDatabase;

    private const string MAINTENANT = '2027-01-20 10:00:00+01:00';

    public function testLaDateEstCelleDuDernierImportApplique(): void
    {
        $this->importer('float_api', 'applique', '2027-01-19 06:00:00+01:00');

        $float = $this->source('float_api');

        self::assertEquals(new \DateTimeImmutable('2027-01-19 06:00:00+01:00'), $float->derniereLe);
        self::assertFalse($float->ancienne);
    }

    public function testUneSourceJamaisImporteeN_aPasDeDate(): void
    {
        $float = $this->source('float_api');

        self::assertNull($float->derniereLe);
        self::assertTrue($float->aucunImport());
        self::assertFalse($float->ancienne, 'Sans import, la mention est « aucun import », pas « ancienne ».');
    }

    public function testUnImportRejeteNeCompteJamais(): void
    {
        $this->importer('float_api', 'applique', '2027-01-18 06:00:00+01:00');
        $this->importer('float_api', 'rejete', '2027-01-20 06:00:00+01:00');

        self::assertEquals(new \DateTimeImmutable('2027-01-18 06:00:00+01:00'), $this->source('float_api')->derniereLe);
    }

    public function testUneSourceAvecSeulementDesRejetsEstSansImport(): void
    {
        $this->importer('float_api', 'rejete', '2027-01-20 06:00:00+01:00');

        self::assertTrue($this->source('float_api')->aucunImport());
    }

    public function testUneSourceEstAncienneAuDelaDuSeuilDeDeuxJours(): void
    {
        $this->importer('float_api', 'applique', '2027-01-17 09:59:00+01:00');

        self::assertTrue($this->source('float_api')->ancienne, 'Plus de 2 jours.');
    }

    public function testExactementDeuxJoursNEstPasAncien(): void
    {
        $this->importer('float_api', 'applique', '2027-01-18 10:00:00+01:00');

        self::assertFalse($this->source('float_api')->ancienne);
    }

    public function testLeSeuilSeModifieEnBaseSansRedeploiement(): void
    {
        $this->importer('float_api', 'applique', '2027-01-15 06:00:00+01:00');
        self::assertTrue($this->source('float_api')->ancienne);

        $this->connexion()->executeStatement("UPDATE seuil SET valeur = 7 WHERE regle = 'source_ancienne'");

        self::assertFalse($this->source('float_api')->ancienne);
    }

    public function testLeSeuilEstSemeParLaMigration(): void
    {
        self::assertSame('2.00', $this->connexion()->fetchOne("SELECT valeur FROM seuil WHERE regle = 'source_ancienne' AND niveau = 'orange'"));
        self::assertSame('jours', $this->connexion()->fetchOne("SELECT unite FROM seuil WHERE regle = 'source_ancienne'"));
    }

    private function source(string $code): FraicheurSource
    {
        $service = new DbalFraicheurSources($this->connexion(), new HorlogeFixe(new \DateTimeImmutable(self::MAINTENANT)));
        foreach ($service->parSource() as $source) {
            if ($source->code === $code) {
                return $source;
            }
        }

        throw new \LogicException($code . ' absente de la liste.');
    }

    private function importer(string $code, string $statut, string $le): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode($code) ?? throw new \LogicException($code);
        $date = new \DateTimeImmutable($le);
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, $date);
        $import->valider();
        'applique' === $statut ? $import->appliquer(10, $date) : $import->rejeter();
        $imports->enregistrer($import);
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
