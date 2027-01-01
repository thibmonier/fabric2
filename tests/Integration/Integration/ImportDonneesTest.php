<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\Correspondance;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceAdapter;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\Transaction;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Integration\Infrastructure\Fixtures\GabaritDates;
use App\Integration\Infrastructure\Storage\StockageFichiersLocal;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Integration\AdaptateurFictif;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Integration\JeuDeDonnees;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// PostgreSQL réel : écriture par paquets, upsert, références, anomalies, parité des adaptateurs (CA-1, CA-2, CA-5).
final class ImportDonneesTest extends KernelTestCase
{
    use ResetDatabase;

    private string $dossier;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/imports-test-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossier . '/*') ?: [] as $fichier) {
            unlink($fichier);
        }
        @rmdir($this->dossier);
    }

    public function testMilleLignesDeTempsSontAppliqueesSurPostgreSql(): void
    {
        $source = $this->source('csv_everwin');
        $this->charger($source, TypeObjet::Clients, JeuDeDonnees::clients());
        $this->charger($source, TypeObjet::Collaborateurs, JeuDeDonnees::collaborateurs());
        $this->charger($source, TypeObjet::Projets, JeuDeDonnees::projets());
        $this->charger($source, TypeObjet::Lots, JeuDeDonnees::lots());

        $import = $this->importerFichier($source, TypeObjet::Temps, JeuDeDonnees::csv(JeuDeDonnees::temps(1000)));

        self::assertSame(StatutImport::Applique, $import->statut);
        self::assertSame(1000, $import->lignes);
        self::assertSame(1000, $this->compter('temps'));
        self::assertSame(0, $this->compter('anomalie'));
        self::assertSame([], glob($this->dossier . '/*'), 'Le fichier est supprimé après traitement.');
    }

    public function testUneLigneAuxJoursNegatifsEstUneAnomalieDeValeurEtLesAutresSontAppliquees(): void
    {
        $source = $this->source('csv_everwin');
        $this->univers($source);
        $lignes = JeuDeDonnees::temps(3);
        $lignes[1] = new LigneImport(3, array_replace($lignes[1]->valeurs, ['jours' => '-1']));

        $import = $this->importerFichier($source, TypeObjet::Temps, JeuDeDonnees::csv(array_values($lignes)));

        self::assertSame(2, $this->compter('temps'));
        self::assertSame(StatutImport::Applique, $import->statut);
        self::assertSame(3, $import->lignes);
        $anomalie = $this->connexion()->fetchAssociative('SELECT ligne, type, message FROM anomalie');
        self::assertIsArray($anomalie);
        self::assertSame(3, $anomalie['ligne']);
        self::assertSame('valeur', $anomalie['type']);
    }

    public function testRejouerLesMemesLignesNeCreePasDeDoublon(): void
    {
        $source = $this->source('csv_everwin');
        $this->univers($source);
        $this->charger($source, TypeObjet::Temps, JeuDeDonnees::temps(10));
        $modifiee = JeuDeDonnees::temps(10);
        $modifiee[0] = new LigneImport(2, array_replace($modifiee[0]->valeurs, ['jours' => '0.75']));

        $this->charger($source, TypeObjet::Temps, $modifiee);

        self::assertSame(10, $this->compter('temps'));
        self::assertSame('0.75', $this->connexion()->fetchOne("SELECT jours FROM temps WHERE cle_source = 'T1'"));
    }

    public function testUneReferenceInconnueEcarteLaLigneEtLaSignale(): void
    {
        $source = $this->source('csv_everwin');
        $this->charger($source, TypeObjet::Clients, JeuDeDonnees::clients());
        $projets = JeuDeDonnees::projets();
        $projets[] = new LigneImport(3, array_replace($projets[0]->valeurs, ['cle_source' => 'P2', 'client' => 'INCONNU']));

        $import = $this->charger($source, TypeObjet::Projets, $projets);

        self::assertSame(1, $this->compter('projet'));
        self::assertSame(StatutImport::Applique, $import->statut);
        $anomalie = $this->connexion()->fetchAssociative('SELECT ligne, type, message FROM anomalie');
        self::assertIsArray($anomalie);
        self::assertSame(3, $anomalie['ligne']);
        self::assertSame('identifiant_inconnu', $anomalie['type']);
        self::assertStringContainsString('« INCONNU »', \is_string($anomalie['message']) ? $anomalie['message'] : '');
    }

    // US-004 CA-1 : une clé introuvable devient une anomalie « identifiant_inconnu » qui retient quoi relier ; la ligne n'est pas appliquée.
    public function testUnCodeCollaborateurInconnuEstSignaleSansEtreApplique(): void
    {
        $source = $this->source('csv_everwin');
        $this->univers($source);
        $lignes = JeuDeDonnees::temps(2);
        $lignes[1] = new LigneImport(3, array_replace($lignes[1]->valeurs, ['collaborateur' => 'C999']));

        $this->charger($source, TypeObjet::Temps, array_values($lignes));

        self::assertSame(1, $this->compter('temps'));
        $anomalie = $this->connexion()->fetchAssociative('SELECT ligne, type, type_objet_reference, cle_reference FROM anomalie');
        self::assertSame(['ligne' => 3, 'type' => 'identifiant_inconnu', 'type_objet_reference' => 'collaborateurs', 'cle_reference' => 'C999'], $anomalie);
    }

    // US-004 CA-3 : une correspondance déjà enregistrée relie la ligne sans anomalie.
    public function testUneCorrespondanceEnregistreeRelieLaLigneSansAnomalie(): void
    {
        $source = $this->source('csv_everwin');
        $this->univers($source);
        $collaborateur = $this->connexion()->fetchOne('SELECT id FROM collaborateur');
        self::assertIsString($collaborateur);
        $this->entityManager()->persist(new Correspondance(Uuid::v7()->toRfc4122(), $source, TypeObjet::Collaborateurs, 'C999', $collaborateur, 'admin', new \DateTimeImmutable()));
        $this->entityManager()->flush();
        $lignes = JeuDeDonnees::temps(1);
        $lignes[0] = new LigneImport(2, array_replace($lignes[0]->valeurs, ['collaborateur' => 'C999']));

        $this->charger($source, TypeObjet::Temps, $lignes);

        self::assertSame(0, $this->compter('anomalie'));
        self::assertSame($collaborateur, $this->connexion()->fetchOne('SELECT collaborateur_id FROM temps'));
    }

    // US-004 CA-2 : relier la clé puis rejouer applique la ligne et fait passer l'anomalie à « résolue ».
    public function testRelierLaCleEtRejouerAppliqueLaLigneEtResoutLAnomalie(): void
    {
        $source = $this->source('csv_everwin');
        $this->univers($source);
        $lignes = JeuDeDonnees::temps(2);
        $lignes[1] = new LigneImport(3, array_replace($lignes[1]->valeurs, ['collaborateur' => 'C999']));
        $lignes = array_values($lignes);
        $import = $this->charger($source, TypeObjet::Temps, $lignes);
        self::assertSame(1, $this->compter('temps'));
        $collaborateur = $this->connexion()->fetchOne('SELECT id FROM collaborateur');
        self::assertIsString($collaborateur);
        $this->entityManager()->persist(new Correspondance(Uuid::v7()->toRfc4122(), $source, TypeObjet::Collaborateurs, 'C999', $collaborateur, 'admin', new \DateTimeImmutable()));
        $this->entityManager()->flush();

        $import->rejouer();
        $this->entityManager()->flush();
        $this->traiter($import, new AdaptateurFictif($lignes), 'inutile');

        self::assertSame(2, $this->compter('temps'), 'La ligne reliée est ajoutée, l\'autre n\'est pas dupliquée.');
        self::assertSame([['resolue' => true, 'type' => 'identifiant_inconnu']], $this->connexion()->fetchAllAssociative('SELECT resolue, type FROM anomalie'));
        self::assertSame(StatutImport::Applique, $import->statut);
    }

    public function testUneAnomalieSansCorrespondanceResteOuverteAuRejeuSansEtreDupliquee(): void
    {
        $source = $this->source('csv_everwin');
        $this->univers($source);
        $lignes = JeuDeDonnees::temps(2);
        $lignes[1] = new LigneImport(3, array_replace($lignes[1]->valeurs, ['collaborateur' => 'C999']));
        $lignes = array_values($lignes);
        $import = $this->charger($source, TypeObjet::Temps, $lignes);

        $import->rejouer();
        $this->entityManager()->flush();
        $this->traiter($import, new AdaptateurFictif($lignes), 'inutile');

        self::assertSame([['resolue' => false, 'ligne' => 3]], $this->connexion()->fetchAllAssociative('SELECT resolue, ligne FROM anomalie'));
    }

    public function testUneCorrespondanceDUneAutreSourceNeRelieRien(): void
    {
        $source = $this->source('csv_everwin');
        $autre = $this->source('csv_float');
        $this->univers($source);
        $collaborateur = $this->connexion()->fetchOne('SELECT id FROM collaborateur');
        self::assertIsString($collaborateur);
        $this->entityManager()->persist(new Correspondance(Uuid::v7()->toRfc4122(), $autre, TypeObjet::Collaborateurs, 'C999', $collaborateur, 'admin', new \DateTimeImmutable()));
        $this->entityManager()->flush();
        $lignes = JeuDeDonnees::temps(1);
        $lignes[0] = new LigneImport(2, array_replace($lignes[0]->valeurs, ['collaborateur' => 'C999']));

        $this->charger($source, TypeObjet::Temps, $lignes);

        self::assertSame(0, $this->compter('temps'));
        self::assertSame(1, $this->compter('anomalie'));
    }

    public function testLeProjetPorteLeCodeDeSonChefDeProjet(): void
    {
        $source = $this->source('csv_everwin');
        $this->charger($source, TypeObjet::Clients, JeuDeDonnees::clients());
        $this->charger($source, TypeObjet::Projets, JeuDeDonnees::projets());

        self::assertSame('camille-cp', $this->connexion()->fetchOne('SELECT chef_projet_code FROM projet'));
        self::assertSame('120000.00', $this->connexion()->fetchOne('SELECT montant_contrat FROM projet'));
        self::assertNull($this->connexion()->fetchOne('SELECT fin_prevue FROM projet'));
    }

    // US-008 : montants du projet (coût prévu, achats), profil du collaborateur et coûts par profil.
    public function testLeCoutPrevuLesAchatsEtLeProfilSontEcrits(): void
    {
        $source = $this->source('csv_everwin');
        $this->charger($source, TypeObjet::Clients, JeuDeDonnees::clients());
        $this->charger($source, TypeObjet::Collaborateurs, JeuDeDonnees::collaborateurs());
        $this->charger($source, TypeObjet::Projets, JeuDeDonnees::projets());

        self::assertSame('84000.50', $this->connexion()->fetchOne('SELECT cout_prevu FROM projet'));
        self::assertSame('2500.00', $this->connexion()->fetchOne('SELECT achats FROM projet'));
        self::assertSame('dev', $this->connexion()->fetchOne('SELECT profil_code FROM collaborateur'));
    }

    public function testLesCoutsParProfilSontImportesEtRejouablesSansDoublon(): void
    {
        $source = $this->source('csv_everwin');

        $this->charger($source, TypeObjet::CoutsProfil, JeuDeDonnees::coutsProfil());
        $this->charger($source, TypeObjet::CoutsProfil, JeuDeDonnees::coutsProfil());

        self::assertSame(2, $this->compter('cout_profil'));
        self::assertSame(['480.00', '510.50'], $this->connexion()->fetchFirstColumn('SELECT cout_journalier FROM cout_profil ORDER BY valable_du'));
        self::assertSame(0, $this->compter('anomalie'));
    }

    public function testUnCoutParProfilNegatifEstUneAnomalieDeValeur(): void
    {
        $lignes = [new LigneImport(2, ['cle_source' => 'CP1', 'profil' => 'dev', 'cout_journalier' => '-5', 'valable_du' => '2026-01-01'])];

        $this->charger($this->source('csv_everwin'), TypeObjet::CoutsProfil, $lignes);

        self::assertSame(0, $this->compter('cout_profil'));
        self::assertSame(1, $this->compter('anomalie'));
    }

    public function testDeuxSourcesPeuventAvoirLaMemeCle(): void
    {
        $this->charger($this->source('csv_everwin'), TypeObjet::Clients, JeuDeDonnees::clients());
        $this->charger($this->source('csv_float'), TypeObjet::Clients, JeuDeDonnees::clients());

        self::assertSame(2, $this->compter('client'));
    }

    // CA-2 : même lot par l'adaptateur CSV et par un adaptateur de test => mêmes LotImport et mêmes données écrites.
    public function testLeMemeLotParLeCsvEtParUnAdaptateurFictifDonneLesMemesDonnees(): void
    {
        $lignes = JeuDeDonnees::temps(30);
        $fichier = $this->ecrireCsv(JeuDeDonnees::csv($lignes));

        $lotCsv = self::getContainer()->get(SourceAdapter::class)->lire($fichier, 's', TypeObjet::Temps);
        $lotTest = (new AdaptateurFictif($lignes))->lire('inutile', 's', TypeObjet::Temps);
        self::assertEquals($lotTest->source, $lotCsv->source);
        self::assertEquals($lotTest->type, $lotCsv->type);
        self::assertEquals($lignes, iterator_to_array($lotCsv->lignes, false));

        $parCsv = $this->source('csv_everwin');
        $parTest = $this->source('csv_float');
        foreach ([$parCsv, $parTest] as $source) {
            $this->univers($source);
        }
        $this->importerAvec(self::getContainer()->get(SourceAdapter::class), $parCsv, TypeObjet::Temps, $fichier);
        $this->importerAvec(new AdaptateurFictif($lignes), $parTest, TypeObjet::Temps, $fichier);

        self::assertSame(60, $this->compter('temps'), '30 lignes par source.');
        self::assertSame($this->empreinteDesTemps($parCsv), $this->empreinteDesTemps($parTest));
        self::assertNotSame('', $this->empreinteDesTemps($parCsv));
    }

    // TASK-020 : le jeu fictif de fixtures/csv s'importe tel quel, dans l'ordre des fichiers, sans anomalie.
    public function testLeJeuFictifSImporteSansAnomalie(): void
    {
        $source = $this->source('csv_everwin');
        $fichiers = ['01-clients' => TypeObjet::Clients, '02-collaborateurs' => TypeObjet::Collaborateurs, '03-projets' => TypeObjet::Projets, '04-lots' => TypeObjet::Lots, '05-temps' => TypeObjet::Temps, '06-couts-profil' => TypeObjet::CoutsProfil];

        foreach ($fichiers as $nom => $type) {
            $contenu = file_get_contents(\dirname(__DIR__, 3) . '/fixtures/csv/' . $nom . '.csv');
            self::assertIsString($contenu);
            $contenu = GabaritDates::resoudre($contenu, HorlogeFigee::instant());
            $import = $this->importerFichier($source, $type, $contenu);
            self::assertSame(StatutImport::Applique, $import->statut, $nom);
        }

        self::assertSame(0, $this->compter('anomalie'));
        self::assertSame(12, $this->compter('projet'));
        self::assertSame(3, $this->connexion()->fetchOne("SELECT COUNT(*) FROM projet WHERE chef_projet_code = 'camille-cp'"));
        self::assertSame(4, $this->connexion()->fetchOne('SELECT COUNT(DISTINCT chef_projet_code) FROM projet'));
        self::assertSame(360, $this->compter('temps'));
        // US-008 CA-3, CA-4, CA-5 : un projet de 6 personnes, un projet de 2 personnes, un projet sans montant de contrat.
        $parProjet = $this->connexion()->fetchFirstColumn('SELECT COUNT(DISTINCT t.collaborateur_id) FROM projet p JOIN temps t ON t.projet_id = p.id GROUP BY p.code');
        self::assertContains(6, $parProjet);
        self::assertContains(2, $parProjet);
        self::assertSame(0, $this->compter('collaborateur WHERE profil_code IS NULL'));
        self::assertGreaterThan(0, $this->compter('projet WHERE montant_contrat IS NULL'));
        self::assertGreaterThan(0, $this->compter('projet WHERE cout_prevu IS NOT NULL AND montant_contrat IS NOT NULL'));
    }

    private function empreinteDesTemps(Source $source): string
    {
        return (string) json_encode($this->connexion()->fetchAllAssociative(
            'SELECT t.cle_source, c.code AS collaborateur, p.code AS projet, l.libelle AS lot, t.jour, t.jours, t.facturable
             FROM temps t JOIN collaborateur c ON c.id = t.collaborateur_id JOIN projet p ON p.id = t.projet_id LEFT JOIN lot l ON l.id = t.lot_id
             WHERE t.source_id = :source ORDER BY t.cle_source',
            ['source' => $source->id],
        ));
    }

    private function source(string $code): Source
    {
        $source = new Source(Uuid::v7()->toRfc4122(), $code, $code);
        $this->entityManager()->persist($source);
        $this->entityManager()->flush();

        return $source;
    }

    private function univers(Source $source): void
    {
        $this->charger($source, TypeObjet::Clients, JeuDeDonnees::clients());
        $this->charger($source, TypeObjet::Collaborateurs, JeuDeDonnees::collaborateurs());
        $this->charger($source, TypeObjet::Projets, JeuDeDonnees::projets());
        $this->charger($source, TypeObjet::Lots, JeuDeDonnees::lots());
    }

    /** @param list<LigneImport> $lignes */
    private function charger(Source $source, TypeObjet $type, array $lignes): Import
    {
        return $this->importerAvec(new AdaptateurFictif($lignes), $source, $type, 'inutile');
    }

    private function importerFichier(Source $source, TypeObjet $type, string $contenu): Import
    {
        return $this->importerAvec(self::getContainer()->get(SourceAdapter::class), $source, $type, $this->ecrireCsv($contenu));
    }

    private function importerAvec(SourceAdapter $adaptateur, Source $source, TypeObjet $type, string $emplacement): Import
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $import = Import::recevoir($imports->prochaineIdentite(), $source, $type, new \DateTimeImmutable());
        $imports->enregistrer($import);
        $this->traiter($import, $adaptateur, $emplacement);

        return $import;
    }

    private function traiter(Import $import, SourceAdapter $adaptateur, string $emplacement): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $handler = new ImporterLotHandler(
            $imports,
            $adaptateur,
            new ValidateurLigne(),
            self::getContainer()->get(EcritureDonnees::class),
            new StockageFichiersLocal($this->dossier),
            new HorlogeFixe(),
            self::getContainer()->get(Transaction::class),
            new \App\Tests\Support\Projet\ProjetsModifiesEnMemoire(),
        );
        $handler(new ImporterLot($import->id, $emplacement));
    }

    private function ecrireCsv(string $contenu): string
    {
        $chemin = (new StockageFichiersLocal($this->dossier))->conserver($this->temporaire($contenu));

        return $chemin;
    }

    private function temporaire(string $contenu): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'imp') ?: throw new \RuntimeException('tempnam');
        file_put_contents($chemin, $contenu);
        register_shutdown_function(static fn(): bool => @unlink($chemin));

        return $chemin;
    }

    private function compter(string $table): int
    {
        $nombre = $this->connexion()->fetchOne(\sprintf('SELECT COUNT(*) FROM %s', $table));

        return \is_int($nombre) ? $nombre : 0;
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
