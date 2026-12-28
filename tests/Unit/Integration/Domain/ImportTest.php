<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Domain;

use App\Integration\Domain\Import;
use App\Integration\Domain\Source;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;
use PHPUnit\Framework\TestCase;

final class ImportTest extends TestCase
{
    private \DateTimeImmutable $maintenant;

    protected function setUp(): void
    {
        $this->maintenant = new \DateTimeImmutable('2026-12-28T10:00:00+01:00');
    }

    public function testUnImportRecuAttendSonTraitement(): void
    {
        $import = $this->recevoir();

        self::assertSame(StatutImport::Recu, $import->statut);
        self::assertSame(0, $import->lignes);
        self::assertNull($import->appliqueLe);
        self::assertSame($this->maintenant, $import->recuLe);
    }

    public function testUnImportValidePuisAppliqueGardeSesLignesEtSaDate(): void
    {
        $import = $this->recevoir();
        $import->valider();
        self::assertSame(StatutImport::Valide, $import->statut);

        $fin = $this->maintenant->modify('+1 minute');
        $import->appliquer(1000, $fin);

        self::assertSame(StatutImport::Applique, $import->statut);
        self::assertSame(1000, $import->lignes);
        self::assertSame($fin, $import->appliqueLe);
    }

    public function testUnImportRejetePeutEtreIssuDuStatutRecu(): void
    {
        $import = $this->recevoir();
        $import->rejeter();

        self::assertSame(StatutImport::Rejete, $import->statut);
    }

    public function testUnImportTermineEstRejouableEtRepartDuStatutRecu(): void
    {
        $import = $this->recevoir();
        $import->appliquer(10, $this->maintenant);

        $import->rejouer();

        self::assertSame(StatutImport::Recu, $import->statut);
        self::assertNull($import->appliqueLe);
    }

    public function testUnImportEnCoursNePeutPasEtreRejoue(): void
    {
        $import = $this->recevoir();

        $this->expectException(\LogicException::class);

        $import->rejouer();
    }

    public function testLeFichierConserveSeRetrouveJusqu_AuRejeu(): void
    {
        $import = $this->recevoir();
        self::assertNull($import->emplacement);

        $import->conserverFichier('/stock/1.csv');
        self::assertSame('/stock/1.csv', $import->emplacement);

        $import->oublierFichier();
        self::assertNull($import->emplacement);
    }

    public function testUnImportTermineNePeutPlusChanger(): void
    {
        $import = $this->recevoir();
        $import->appliquer(1, $this->maintenant);

        $this->expectException(\LogicException::class);

        $import->rejeter();
    }

    public function testUnImportRejeteNePeutPasEtreValide(): void
    {
        $import = $this->recevoir();
        $import->rejeter();

        $this->expectException(\LogicException::class);

        $import->valider();
    }

    public function testLesStatutsOntUnLibelleLisibleEtLesFinauxSontTermines(): void
    {
        self::assertSame('Appliqué', StatutImport::Applique->libelle());
        self::assertTrue(StatutImport::Applique->estTermine());
        self::assertTrue(StatutImport::Rejete->estTermine());
        self::assertFalse(StatutImport::Recu->estTermine());
        self::assertFalse(StatutImport::Valide->estTermine());
        self::assertNotSame(StatutImport::Recu->libelle(), StatutImport::Valide->libelle());
    }

    private function recevoir(): Import
    {
        return Import::recevoir('imp-1', new Source('src-1', 'csv_everwin', 'CSV Everwin'), TypeObjet::Temps, $this->maintenant);
    }
}
