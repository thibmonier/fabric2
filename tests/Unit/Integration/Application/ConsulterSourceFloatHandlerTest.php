<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\ConsulterSourceFloatHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\Source;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ImportsEnMemoire;
use PHPUnit\Framework\TestCase;

// US-024 : ce que la carte « Float » de l'écran Imports affiche (le dernier import, le dernier appliqué, le prochain à 06:00 Paris).
final class ConsulterSourceFloatHandlerTest extends TestCase
{
    private ImportsEnMemoire $imports;
    private Source $float;

    protected function setUp(): void
    {
        $this->imports = new ImportsEnMemoire();
        $this->float = new Source('s-float', 'float_api', 'API Float');
    }

    public function testSansImportFloatLaCarteNAffichePasDeDate(): void
    {
        $vue = $this->handler('2027-01-18 10:00')();

        self::assertNull($vue->dernier);
        self::assertNull($vue->dernierApplique);
    }

    public function testLeDernierImportRejeteGardeLeDernierAppliqueSousLesYeux(): void
    {
        $this->importer('2027-01-14 06:00', 'applique', 124);
        $this->importer('2027-01-18 06:00', 'rejete');
        $this->importerCsv('2027-01-19 06:00');

        $vue = $this->handler('2027-01-19 07:00')();

        self::assertSame('rejete', $vue->dernier?->statut);
        self::assertSame(124, $vue->dernierApplique?->lignes);
        self::assertSame('2027-01-14', $vue->dernierApplique->appliqueLe?->format('Y-m-d'));
    }

    public function testLeProchainImportEstAujourdhuiAvantSixHeuresSinonDemain(): void
    {
        $paris = new \DateTimeZone('Europe/Paris');

        self::assertEquals(new \DateTimeImmutable('2027-01-19 06:00', $paris), $this->handler('2027-01-19 05:59')()->prochain);
        self::assertEquals(new \DateTimeImmutable('2027-01-20 06:00', $paris), $this->handler('2027-01-19 06:00')()->prochain);
    }

    private function importer(string $le, string $statut, int $lignes = 0): void
    {
        $import = Import::recevoir($this->imports->prochaineIdentite(), $this->float, TypeObjet::Affectations, new \DateTimeImmutable($le, new \DateTimeZone('Europe/Paris')));
        $this->imports->enregistrer($import);
        $import->valider();
        'applique' === $statut ? $import->appliquer($lignes, $import->recuLe) : $import->rejeter();
    }

    private function importerCsv(string $le): void
    {
        $this->imports->enregistrer(Import::recevoir($this->imports->prochaineIdentite(), new Source('s-csv', 'csv_everwin', 'CSV'), TypeObjet::Temps, new \DateTimeImmutable($le, new \DateTimeZone('Europe/Paris'))));
    }

    private function handler(string $maintenant): ConsulterSourceFloatHandler
    {
        return new ConsulterSourceFloatHandler($this->imports, new HorlogeFixe(new \DateTimeImmutable($maintenant, new \DateTimeZone('Europe/Paris'))));
    }
}
