<?php

declare(strict_types=1);

namespace App\Tests\Unit\Integration\Application;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\FichierInvalide;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportInconnu;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\ProblemeLigne;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeAnomalie;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Tests\Support\Integration\AdaptateurFictif;
use App\Tests\Support\Integration\EcritureEnregistree;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\ImportsEnMemoire;
use App\Tests\Support\Integration\SourcesEnMemoire;
use App\Tests\Support\Integration\StockageEnMemoire;
use App\Tests\Support\Integration\TransactionEnMemoire;
use PHPUnit\Framework\TestCase;

final class ImporterLotHandlerTest extends TestCase
{
    private ImportsEnMemoire $imports;
    private AdaptateurFictif $adaptateur;
    private \App\Tests\Support\Projet\ProjetsModifiesEnMemoire $projets;
    private EcritureEnregistree $ecriture;
    private StockageEnMemoire $stockage;
    private HorlogeFixe $horloge;
    private TransactionEnMemoire $transaction;
    private Import $import;

    protected function setUp(): void
    {
        $this->imports = new ImportsEnMemoire();
        $this->projets = new \App\Tests\Support\Projet\ProjetsModifiesEnMemoire();
        $this->adaptateur = new AdaptateurFictif();
        $this->ecriture = new EcritureEnregistree();
        $this->stockage = new StockageEnMemoire();
        $this->transaction = new TransactionEnMemoire();
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2026-12-28T10:05:00+01:00'));
        $this->import = Import::recevoir('imp-9', (new SourcesEnMemoire())->source, TypeObjet::Clients, new \DateTimeImmutable('2026-12-28T10:00:00+01:00'));
        $this->imports->enregistrer($this->import);
    }

    public function testMilleLignesSontEcritesParPaquetsDe500EtLImportDevientApplique(): void
    {
        $this->adaptateur->lignes = $this->clients(1000);

        $this->traiter();

        self::assertSame([500, 500], array_map('count', $this->ecriture->paquets));
        self::assertSame(StatutImport::Applique, $this->import->statut);
        self::assertSame(1000, $this->import->lignes);
        self::assertEquals($this->horloge->instant, $this->import->appliqueLe);
        self::assertSame([], $this->imports->anomalies);
    }

    // US-016 : les alertes de tous les projets sont recalculées après un import appliqué, jamais après un rejet.
    public function testUnImportAppliqueDemandeLeRecalculDesProjets(): void
    {
        $this->adaptateur->lignes = $this->clients(3);

        $this->traiter();

        self::assertSame(1, $this->projets->tous);
    }

    // US-005 CA-5 : tout le lot s'écrit dans une seule transaction ; une erreur en cours de route l'annule en entier.
    public function testToutLeLotEstEcritDansUneSeuleTransaction(): void
    {
        $this->adaptateur->lignes = $this->clients(1000);

        $this->traiter();

        self::assertSame(1, $this->transaction->executions);
    }

    public function testUneErreurDeBaseAuMilieuDUnPaquetRejetteLImportEtGardeLeFichierPourLeRejeu(): void
    {
        $this->import->conserverFichier('/stock/x.csv');
        $this->adaptateur->lignes = $this->clients(1000);
        $this->ecriture->echecAuPaquet = 2;

        $this->traiter();

        self::assertSame(StatutImport::Rejete, $this->import->statut);
        self::assertSame(0, $this->import->lignes);
        self::assertSame([], $this->stockage->supprimes);
        self::assertSame('/stock/x.csv', $this->import->emplacement);
    }

    public function testLeFichierEstSupprimeApresTraitement(): void
    {
        $this->adaptateur->lignes = $this->clients(1);

        $this->traiter();

        self::assertSame(['/stock/x.csv'], $this->stockage->supprimes);
    }

    public function testUneLigneInvalideDevientUneAnomalieEtLesAutresSontEcrites(): void
    {
        $lignes = $this->clients(3);
        $lignes[1] = new LigneImport(3, ['cle_source' => 'K2', 'nom' => '']);
        $this->adaptateur->lignes = array_values($lignes);

        $this->traiter();

        self::assertCount(1, $this->ecriture->paquets);
        self::assertSame([2, 4], array_map(static fn(LigneImport $l): int => $l->numero, $this->ecriture->paquets[0]));
        $anomalies = $this->imports->anomalies['imp-9'];
        self::assertCount(1, $anomalies);
        self::assertSame(3, $anomalies[0]->ligne);
        self::assertSame(TypeAnomalie::Format, $anomalies[0]->type);
        self::assertSame(3, $this->import->lignes);
        self::assertSame(StatutImport::Applique, $this->import->statut);
    }

    public function testLesLignesNonEcritesParLEcritureDeviennentDesAnomalies(): void
    {
        $this->adaptateur->lignes = $this->clients(1);
        $this->ecriture->problemes = [new ProblemeLigne(2, TypeAnomalie::Valeur, 'client inconnu')];

        $this->traiter();

        self::assertSame('client inconnu', $this->imports->anomalies['imp-9'][0]->message);
    }

    public function testUnFichierIllisibleRejetteLImportEtEstSupprime(): void
    {
        $this->adaptateur->erreur = FichierInvalide::nonUtf8();

        $this->traiter();

        self::assertSame(StatutImport::Rejete, $this->import->statut);
        self::assertSame([], $this->ecriture->paquets);
        self::assertSame(['/stock/x.csv'], $this->stockage->supprimes);
    }

    public function testUnImportDejaTermineNEstPasRetraiteMaisSonFichierEstSupprime(): void
    {
        $this->import->rejeter();
        $this->adaptateur->lignes = $this->clients(1);

        $this->traiter();

        self::assertSame([], $this->ecriture->paquets);
        self::assertSame(['/stock/x.csv'], $this->stockage->supprimes);
    }

    public function testUnImportInconnuEstSignale(): void
    {
        $this->expectException(ImportInconnu::class);

        $this->handler()(new ImporterLot('absent', '/stock/x.csv'));
    }

    // US-004 CA-2 : au rejeu, une anomalie qui ne se reproduit plus passe « résolue » (elle reste dans l'historique).
    public function testUneAnomalieQuiNeSeReproduitPlusPasseResolueAuRejeu(): void
    {
        $this->imports->ajouterAnomalies($this->import, [new ProblemeLigne(9, TypeAnomalie::IdentifiantInconnu, 'ancienne')]);
        $this->adaptateur->lignes = $this->clients(1);

        $this->traiter();

        self::assertCount(1, $this->imports->anomalies['imp-9']);
        self::assertTrue($this->imports->anomalies['imp-9'][0]->resolue);
        self::assertSame(0, $this->imports->nombresAnomalies([$this->import])['imp-9']);
    }

    public function testUneAnomalieQuiSeReproduitResteOuverteSansEtreDupliquee(): void
    {
        $this->imports->ajouterAnomalies($this->import, [new ProblemeLigne(2, TypeAnomalie::Valeur, 'client inconnu')]);
        $this->adaptateur->lignes = $this->clients(1);
        $this->ecriture->problemes = [new ProblemeLigne(2, TypeAnomalie::Valeur, 'client inconnu')];

        $this->traiter();

        self::assertCount(1, $this->imports->anomalies['imp-9']);
        self::assertFalse($this->imports->anomalies['imp-9'][0]->resolue);
    }

    // Le fichier reste disponible pour le rejeu tant qu'il y a des anomalies à corriger.
    public function testLeFichierEstConserveTantQuUneAnomalieResteOuverte(): void
    {
        $this->import->conserverFichier('/stock/x.csv');
        $this->adaptateur->lignes = $this->clients(1);
        $this->ecriture->problemes = [new ProblemeLigne(2, TypeAnomalie::IdentifiantInconnu, 'inconnu')];

        $this->traiter();

        self::assertSame([], $this->stockage->supprimes);
        self::assertSame('/stock/x.csv', $this->import->emplacement);
    }

    public function testLeFichierEstOublieQuandPlusAucuneAnomalieNeResteOuverte(): void
    {
        $this->import->conserverFichier('/stock/x.csv');
        $this->adaptateur->lignes = $this->clients(1);

        $this->traiter();

        self::assertSame(['/stock/x.csv'], $this->stockage->supprimes);
        self::assertNull($this->import->emplacement);
    }

    // US-067 : un constat de l'adaptateur (total incohérent…) devient une anomalie sans être validé ni écrit ; les autres lignes continuent.
    public function testUnConstatDeLAdaptateurDevientUneAnomalieSansEtreEcrit(): void
    {
        $constat = new ProblemeLigne(7, TypeAnomalie::TotalIncoherent, 'Total planifié incohérent');
        $this->adaptateur->lignes = [...$this->clients(2), new LigneImport(7, [], $constat)];

        $this->traiter();

        self::assertCount(2, $this->ecriture->paquets[0]);
        self::assertCount(1, $this->imports->anomalies['imp-9']);
        self::assertSame(TypeAnomalie::TotalIncoherent, $this->imports->anomalies['imp-9'][0]->type);
        self::assertSame(7, $this->imports->anomalies['imp-9'][0]->ligne);
        self::assertSame(StatutImport::Applique, $this->import->statut);
        self::assertSame(3, $this->import->lignes);
    }

    // US-067 : la fraîcheur d'une source à fichier est la date de ses données, pas celle du dépôt.
    public function testLaDateDesDonneesDuLotEstConserveeSurLImport(): void
    {
        $this->adaptateur->lignes = $this->clients(1);
        $this->adaptateur->donneesAu = new \DateTimeImmutable('2027-01-02T10:21:00+01:00');

        $this->traiter();

        self::assertEquals(new \DateTimeImmutable('2027-01-02T10:21:00+01:00'), $this->import->donneesAu);
        self::assertEquals($this->horloge->instant, $this->import->appliqueLe);
    }

    public function testSansDateDeDonneesLImportNEnPorteAucune(): void
    {
        $this->adaptateur->lignes = $this->clients(1);

        $this->traiter();

        self::assertNull($this->import->donneesAu);
    }

    private function traiter(): void
    {
        $this->handler()(new ImporterLot('imp-9', '/stock/x.csv'));
    }

    private function handler(): ImporterLotHandler
    {
        return new ImporterLotHandler($this->imports, $this->adaptateur, new ValidateurLigne(), $this->ecriture, $this->stockage, $this->horloge, $this->transaction, $this->projets);
    }

    /** @return list<LigneImport> */
    private function clients(int $nombre): array
    {
        $lignes = [];
        for ($i = 1; $i <= $nombre; ++$i) {
            $lignes[] = new LigneImport($i + 1, ['cle_source' => 'K' . $i, 'nom' => 'Client ' . $i]);
        }

        return $lignes;
    }
}
