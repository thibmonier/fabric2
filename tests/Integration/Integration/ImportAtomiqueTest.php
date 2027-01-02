<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportEnCours;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\Source;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;
use App\Integration\Infrastructure\Storage\StockageFichiersLocal;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-005 CA-4 et CA-5 sur PostgreSQL réel : un import s'applique en entier ou pas du tout ; un seul import en cours par source.
final class ImportAtomiqueTest extends KernelTestCase
{
    use ResetDatabase;

    private string $dossier;
    private Source $source;

    protected function setUp(): void
    {
        $this->dossier = sys_get_temp_dir() . '/atomique-' . bin2hex(random_bytes(4));
        $this->source = new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'Export CSV de test');
        $this->entityManager()->persist($this->source);
        $this->entityManager()->flush();
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dossier . '/*') ?: [] as $fichier) {
            unlink($fichier);
        }
        @rmdir($this->dossier);
    }

    // Erreur de base de données réelle : une clé de plus de 100 caractères dans le second paquet de 500.
    public function testUneErreurDeBaseDansLeSecondPaquetAnnuleLePremierEtRejetteLImport(): void
    {
        $import = $this->recevoir($this->csvDeClients(600, avecCleTropLongueALaLigne: 600));

        $this->traiter($import);

        self::assertSame(StatutImport::Rejete, $import->statut);
        self::assertSame(0, $this->compter('client'), 'Aucune ligne partielle : le premier paquet est annulé aussi.');
        self::assertSame(0, $this->compter('anomalie'));
        self::assertNotNull($import->emplacement);
        self::assertFileExists((string) $import->emplacement, 'Le fichier reste pour rejouer après correction.');
        self::assertSame(StatutImport::Rejete->value, $this->connexion()->fetchOne('SELECT statut FROM import'));
    }

    // Fichier illisible (non UTF-8) à la ligne 600 : lève le « shortcut » de US-002, rien n'est gardé.
    public function testUnFichierNonUtf8ALaFinNeLaisseAucuneLigne(): void
    {
        $import = $this->recevoir($this->csvDeClients(599) . "K600;Client \xE9\xE9\n");

        $this->traiter($import);

        self::assertSame(StatutImport::Rejete, $import->statut);
        self::assertSame(0, $this->compter('client'));
        self::assertSame(0, $this->compter('anomalie'));
    }

    public function testUnImportRejeteSePeutRejouerApresCorrection(): void
    {
        $import = $this->recevoir($this->csvDeClients(600, avecCleTropLongueALaLigne: 600));
        $this->traiter($import);
        file_put_contents((string) $import->emplacement, $this->csvDeClients(600));
        $import->rejouer();
        $this->entityManager()->flush();

        $this->traiter($import);

        self::assertSame(StatutImport::Applique, $import->statut);
        self::assertSame(600, $this->compter('client'));
    }

    // Filet de sécurité de CA-4 : même si deux dépôts passent le contrôle en même temps, la base n'en laisse passer qu'un.
    public function testLaBaseRefuseUnSecondImportEnCoursPourLaMemeSourceEtLeMemeType(): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $imports->enregistrer(Import::recevoir($imports->prochaineIdentite(), $this->source, TypeObjet::Clients, new \DateTimeImmutable()));

        $this->expectException(ImportEnCours::class);

        $imports->enregistrer(Import::recevoir($imports->prochaineIdentite(), $this->source, TypeObjet::Clients, new \DateTimeImmutable()));
    }

    private function csvDeClients(int $nombre, ?int $avecCleTropLongueALaLigne = null): string
    {
        $csv = "cle_source;nom\n";
        for ($i = 1; $i <= $nombre; ++$i) {
            $cle = $i === $avecCleTropLongueALaLigne ? str_repeat('K', 101) : 'K' . $i;
            $csv .= $cle . ';Client ' . $i . "\n";
        }

        return $csv;
    }

    private function recevoir(string $csv): Import
    {
        $chemin = tempnam(sys_get_temp_dir(), 'atom') ?: throw new \RuntimeException('tempnam');
        file_put_contents($chemin, $csv);
        $emplacement = (new StockageFichiersLocal($this->dossier))->conserver($chemin);
        unlink($chemin);
        $imports = self::getContainer()->get(ImportRepository::class);
        $import = Import::recevoir($imports->prochaineIdentite(), $this->source, TypeObjet::Clients, new \DateTimeImmutable());
        $import->conserverFichier($emplacement);
        $imports->enregistrer($import);

        return $import;
    }

    private function traiter(Import $import): void
    {
        $handler = new ImporterLotHandler(
            self::getContainer()->get(ImportRepository::class),
            self::getContainer()->get(\App\Integration\Domain\SourceAdapter::class),
            new \App\Integration\Domain\ValidateurLigne(),
            self::getContainer()->get(\App\Integration\Domain\EcritureDonnees::class),
            new StockageFichiersLocal($this->dossier),
            new \App\Tests\Support\Integration\HorlogeFixe(),
            self::getContainer()->get(\App\Integration\Domain\Transaction::class),
            new \App\Tests\Support\Projet\ProjetsModifiesEnMemoire(),
        );
        $handler(new ImporterLot($import->id, (string) $import->emplacement));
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
