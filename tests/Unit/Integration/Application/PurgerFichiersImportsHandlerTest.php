<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\PurgerFichiersImportsHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ImportsEnMemoire;
use App\Tests\Support\Integration\SourcesEnMemoire;
use App\Tests\Support\Integration\StockageEnMemoire;
use PHPUnit\Framework\TestCase;

// Audit sécurité s9 : le fichier brut gardé pour le rejeu (notes, motifs d'absence) disparaît 7 jours après le dépôt.
final class PurgerFichiersImportsHandlerTest extends TestCase
{
    private ImportsEnMemoire $imports;
    private StockageEnMemoire $stockage;
    private SourcesEnMemoire $sources;

    protected function setUp(): void
    {
        $this->imports = new ImportsEnMemoire();
        $this->stockage = new StockageEnMemoire();
        $this->sources = new SourcesEnMemoire();
    }

    public function testLeFichierDeposeDepuisPlusDeSeptJoursEstSupprimeEtOublie(): void
    {
        $vieux = $this->importTermine('imp-vieux', '2026-12-25T09:00:00+01:00', '/stock/vieux.csv');

        $this->purger();

        self::assertSame(['/stock/vieux.csv'], $this->stockage->supprimes);
        self::assertNull($vieux->emplacement);
    }

    public function testLeFichierDeMoinsDeSeptJoursResteRejouable(): void
    {
        $recent = $this->importTermine('imp-recent', '2026-12-26T11:00:00+01:00', '/stock/recent.csv');

        $this->purger();

        self::assertSame([], $this->stockage->supprimes);
        self::assertSame('/stock/recent.csv', $recent->emplacement);
    }

    public function testUnImportEnCoursGardeSonFichierQuelqueSoitSonAge(): void
    {
        $enCours = Import::recevoir('imp-cours', $this->sources->source, TypeObjet::Temps, new \DateTimeImmutable('2026-12-01T09:00:00+01:00'));
        $enCours->conserverFichier('/stock/cours.csv');
        $this->imports->enregistrer($enCours);

        $this->purger();

        self::assertSame([], $this->stockage->supprimes);
        self::assertSame('/stock/cours.csv', $enCours->emplacement);
    }

    public function testUnImportSansFichierEstIgnore(): void
    {
        $this->importTermine('imp-sans', '2026-12-01T09:00:00+01:00', null);

        $this->purger();

        self::assertSame([], $this->stockage->supprimes);
    }

    private function importTermine(string $id, string $recuLe, ?string $emplacement): Import
    {
        $import = Import::recevoir($id, $this->sources->source, TypeObjet::Temps, new \DateTimeImmutable($recuLe));
        null === $emplacement || $import->conserverFichier($emplacement);
        $import->appliquer(3, new \DateTimeImmutable($recuLe));
        $this->imports->enregistrer($import);

        return $import;
    }

    private function purger(): void
    {
        (new PurgerFichiersImportsHandler($this->imports, $this->stockage, new HorlogeFixe(new \DateTimeImmutable('2027-01-02T10:00:00+01:00'))))();
    }
}
