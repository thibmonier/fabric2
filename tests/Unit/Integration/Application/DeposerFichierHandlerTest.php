<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\DeposerFichier;
use App\Integration\Application\DeposerFichierHandler;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\SourceInconnue;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeAnomalie;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\AdaptateurFictif;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ImportsEnMemoire;
use App\Tests\Support\Integration\PlanificateurEnMemoire;
use App\Tests\Support\Integration\SourcesEnMemoire;
use App\Tests\Support\Integration\StockageEnMemoire;
use PHPUnit\Framework\TestCase;

final class DeposerFichierHandlerTest extends TestCase
{
    private ImportsEnMemoire $imports;
    private AdaptateurFictif $adaptateur;
    private StockageEnMemoire $stockage;
    private PlanificateurEnMemoire $planificateur;

    protected function setUp(): void
    {
        $this->imports = new ImportsEnMemoire();
        $this->adaptateur = new AdaptateurFictif();
        $this->stockage = new StockageEnMemoire();
        $this->planificateur = new PlanificateurEnMemoire();
    }

    public function testUnDepotValideCreeUnImportRecuEtPlanifieSonTraitement(): void
    {
        $id = $this->handler()(new DeposerFichier('csv_everwin', 'temps', '/tmp/php1'));

        $import = $this->imports->parId($id);
        self::assertNotNull($import);
        self::assertSame(StatutImport::Recu, $import->statut);
        self::assertSame(TypeObjet::Temps, $import->typeObjet);
        self::assertSame('csv_everwin', $import->source->code);
        self::assertCount(1, $this->planificateur->messages);
        self::assertSame($id, $this->planificateur->messages[0]->importId);
        self::assertSame('/stock/0.csv', $this->planificateur->messages[0]->emplacement);
    }

    public function testLImportGardeLeNomDuFichierDepose(): void
    {
        $id = $this->handler()(new DeposerFichier('csv_everwin', 'temps', '/tmp/php1', 'temps-2027-w02.csv'));

        self::assertSame('temps-2027-w02.csv', $this->imports->parId($id)?->nomFichier);
    }

    public function testLeNomDuFichierRedeposeEstMisAJourAuRejeu(): void
    {
        $this->stockage->contenus['/tmp/php1'] = "a\n";
        $id = $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php1', 'ancien.csv'));
        $this->imports->parId($id)?->rejeter();
        $this->stockage->contenus['/tmp/php2'] = "a\n";

        $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php2', 'nouveau.csv'));

        self::assertSame('nouveau.csv', $this->imports->parId($id)?->nomFichier);
    }

    public function testLImportPorteLEmpreinteSha256DuFichierDepose(): void
    {
        $this->stockage->contenus['/tmp/php1'] = "cle_source;nom\nK1;A\n";

        $id = $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php1'));

        self::assertSame(hash('sha256', "cle_source;nom\nK1;A\n"), $this->imports->parId($id)?->empreinte);
    }

    // US-005 CA-1 : le même lot déjà appliqué sans anomalie ouverte n'écrit rien et est marqué « déjà appliqué ».
    public function testLeMemeLotDejaAppliqueEstMarqueDejaAppliqueSansRienPlanifier(): void
    {
        $premier = $this->deposerEtAppliquer('/tmp/php1', 'lot A');

        $second = $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php2'));

        self::assertSame($premier, $second, 'Le même import est retrouvé.');
        self::assertSame(StatutImport::DejaApplique, $this->imports->parId($second)?->statut);
        self::assertCount(1, $this->imports->imports);
        self::assertCount(1, $this->planificateur->messages, 'Rien de nouveau à traiter.');
        self::assertCount(0, $this->stockage->supprimes, 'Le fichier du premier dépôt a déjà été libéré par le worker.');
        self::assertCount(1, $this->stockage->conserves, 'Le second fichier n\'est pas conservé.');
    }

    public function testLeMemeLotAvecDesAnomaliesOuvertesEstRetraiteSurLeMemeImport(): void
    {
        $premier = $this->deposerEtAppliquer('/tmp/php1', 'lot A');
        $import = $this->imports->parId($premier) ?? throw new \LogicException();
        $import->conserverFichier('/stock/0.csv');
        $this->imports->ajouterAnomalies($import, [new ProblemeLigne(3, TypeAnomalie::IdentifiantInconnu, 'inconnu')]);

        $second = $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php2'));

        self::assertSame($premier, $second);
        self::assertSame(StatutImport::Recu, $import->statut);
        self::assertCount(2, $this->planificateur->messages);
        self::assertSame('/stock/1.csv', $this->planificateur->messages[1]->emplacement);
        self::assertSame('/stock/1.csv', $import->emplacement);
        self::assertSame(['/stock/0.csv'], $this->stockage->supprimes, 'L\'ancien fichier est remplacé.');
    }

    public function testLeMemeLotRejeteEstRetraiteSurLeMemeImport(): void
    {
        $this->stockage->contenus['/tmp/php1'] = $this->stockage->contenus['/tmp/php2'] = 'lot R';
        $premier = $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php1'));
        $import = $this->imports->parId($premier) ?? throw new \LogicException();
        $import->rejeter();

        $second = $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php2'));

        self::assertSame($premier, $second);
        self::assertSame(StatutImport::Recu, $import->statut);
        self::assertCount(2, $this->planificateur->messages);
    }

    public function testUnLotDifferentCreeUnNouvelImport(): void
    {
        $premier = $this->deposerEtAppliquer('/tmp/php1', 'lot A');
        $this->stockage->contenus['/tmp/php2'] = 'lot B';

        $second = $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php2'));

        self::assertNotSame($premier, $second);
        self::assertSame(StatutImport::Recu, $this->imports->parId($second)?->statut);
    }

    private function deposerEtAppliquer(string $chemin, string $contenu): string
    {
        $this->stockage->contenus[$chemin] = $contenu;
        $this->stockage->contenus['/tmp/php2'] = $contenu;
        $id = $this->handler()(new DeposerFichier('csv_everwin', 'clients', $chemin));
        $this->imports->parId($id)?->appliquer(1, new \DateTimeImmutable());

        return $id;
    }

    // US-005 CA-4 : un second dépôt pour une source dont un import est en cours est refusé, sans aucune trace.
    public function testUnSecondDepotPendantUnImportEnCoursEstRefuse(): void
    {
        $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php1'));

        try {
            $this->handler()(new DeposerFichier('csv_everwin', 'temps', '/tmp/php2'));
            self::fail('Un 409 est attendu.');
        } catch (ImportEnCours $erreur) {
            self::assertStringContainsString('csv_everwin', $erreur->getMessage());
            self::assertCount(1, $this->imports->imports);
            self::assertCount(1, $this->stockage->conserves);
            self::assertCount(1, $this->planificateur->messages);
        }
    }

    public function testUnDepotEstPossibleUneFoisLImportPrecedentTermine(): void
    {
        $premier = $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php1'));
        $this->imports->parId($premier)?->rejeter();

        $second = $this->handler()(new DeposerFichier('csv_everwin', 'temps', '/tmp/php2'));

        self::assertNotSame($premier, $second);
    }

    public function testUnFichierInvalideNeLaisseAucuneTrace(): void
    {
        $this->adaptateur->erreur = FichierInvalide::enTetesManquants('nom');

        try {
            $this->handler()(new DeposerFichier('csv_everwin', 'clients', '/tmp/php1'));
            self::fail('Un rejet est attendu.');
        } catch (FichierInvalide) {
            self::assertSame([], $this->imports->imports);
            self::assertSame([], $this->stockage->conserves);
            self::assertSame([], $this->planificateur->messages);
        }
    }

    public function testUneSourceInconnueEstRefusee(): void
    {
        $this->expectException(SourceInconnue::class);

        $this->handler()(new DeposerFichier('inconnue', 'clients', '/tmp/php1'));
    }

    public function testUnTypeInconnuEstRefuse(): void
    {
        $this->expectException(FichierInvalide::class);
        $this->expectExceptionMessage('Type d\'objet inconnu');

        $this->handler()(new DeposerFichier('csv_everwin', 'factures', '/tmp/php1'));
    }

    // La source Float n'a pas de fichier : un CSV déposé avec ce code lancerait l'API au lieu de lire le fichier.
    public function testUnFichierNePeutPasEtreDeposeSurLaSourceFloat(): void
    {
        $sources = new class implements \App\Integration\Domain\SourceRepository {
            public function parCode(string $code): \App\Integration\Domain\Source
            {
                return new \App\Integration\Domain\Source('s', $code, 'API Float');
            }

            public function toutes(): array
            {
                return [];
            }
        };
        $handler = new DeposerFichierHandler($sources, $this->adaptateur, $this->stockage, $this->imports, $this->planificateur, new HorlogeFixe());

        try {
            $handler(new DeposerFichier('float_api', 'affectations', '/tmp/php1'));
            self::fail('Le dépôt aurait dû être refusé.');
        } catch (FichierInvalide) {
            self::assertCount(0, $this->planificateur->messages);
        }
    }

    // US-067 : un export Float alimente deux types ; il se dépose une fois par type, sans que l'un ne bloque l'autre.
    public function testLeMemeExportPeopleSeDeposeUneFoisParType(): void
    {
        $this->stockage->contenus['/tmp/export'] = "export\n";
        $handler = $this->handlerPourSource('float-people');

        $affectations = $handler(new DeposerFichier('float-people', 'affectations', '/tmp/export'));
        $this->imports->parId($affectations)?->rejeter();
        $absences = $handler(new DeposerFichier('float-people', 'absences', '/tmp/export'));

        self::assertNotSame($affectations, $absences);
        self::assertSame(TypeObjet::Absences, $this->imports->parId($absences)?->typeObjet);
    }

    public function testRedeposerLeMemeExportPeopleDuMemeTypeRetrouveSonImport(): void
    {
        $this->stockage->contenus['/tmp/export'] = "export\n";
        $handler = $this->handlerPourSource('float-people');
        $premier = $handler(new DeposerFichier('float-people', 'affectations', '/tmp/export'));
        $this->imports->parId($premier)?->rejeter();

        $second = $handler(new DeposerFichier('float-people', 'affectations', '/tmp/export'));

        self::assertSame($premier, $second);
    }

    public function testLeControleDeDepotConnaitLaSource(): void
    {
        $this->handlerPourSource('float-people')(new DeposerFichier('float-people', 'affectations', '/tmp/export'));

        self::assertSame('float-people', $this->adaptateur->derniereSourceVerifiee);
    }

    private function handlerPourSource(string $code): DeposerFichierHandler
    {
        return new DeposerFichierHandler(new SourcesEnMemoire($code), $this->adaptateur, $this->stockage, $this->imports, $this->planificateur, new HorlogeFixe());
    }

    private function handler(): DeposerFichierHandler
    {
        return new DeposerFichierHandler(new SourcesEnMemoire(), $this->adaptateur, $this->stockage, $this->imports, $this->planificateur, new HorlogeFixe());
    }
}
