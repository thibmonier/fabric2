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

    public function testUnImportPorteLEmpreinteSha256DeSonLot(): void
    {
        $import = $this->recevoir();
        self::assertNull($import->empreinte);

        $import->identifier(hash('sha256', 'lot'));

        self::assertSame(hash('sha256', 'lot'), $import->empreinte);
    }

    public function testUneEmpreinteQuiNEstPasUnSha256EstRefusee(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->recevoir()->identifier('pas-une-empreinte');
    }

    public function testUnImportAppliqueRejoueALIdentiqueDevientDejaApplique(): void
    {
        $import = $this->recevoir();
        $import->appliquer(10, $this->maintenant);

        $import->constaterDejaApplique();

        self::assertSame(StatutImport::DejaApplique, $import->statut);
        self::assertTrue($import->statut->estTermine());
        self::assertSame('Déjà appliqué, rien à écrire', $import->statut->libelle());
        self::assertSame(10, $import->lignes);
        self::assertSame($this->maintenant, $import->appliqueLe);
    }

    public function testDejaAppliqueSeConstateAussiDeNouveau(): void
    {
        $import = $this->recevoir();
        $import->appliquer(1, $this->maintenant);
        $import->constaterDejaApplique();

        $import->constaterDejaApplique();

        self::assertSame(StatutImport::DejaApplique, $import->statut);
    }

    public function testUnImportNonAppliqueNePeutPasEtreDejaApplique(): void
    {
        $import = $this->recevoir();
        $import->rejeter();

        $this->expectException(\LogicException::class);

        $import->constaterDejaApplique();
    }

    public function testUnImportDejaAppliqueEstRejouable(): void
    {
        $import = $this->recevoir();
        $import->appliquer(1, $this->maintenant);
        $import->constaterDejaApplique();

        $import->rejouer();

        self::assertSame(StatutImport::Recu, $import->statut);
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
