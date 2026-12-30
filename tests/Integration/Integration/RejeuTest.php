<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Application\DeposerFichier;
use App\Integration\Application\DeposerFichierHandler;
use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\Correspondance;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\Source;
use App\Integration\Domain\StatutImport;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Integration\JeuDeDonnees;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-005 sur PostgreSQL réel : dépôt, traitement par le worker puis rejeu du même fichier ou d'un fichier corrigé (CA-1 à CA-3).
final class RejeuTest extends KernelTestCase
{
    use ResetDatabase;

    private Source $source;
    private int $traites = 0;

    protected function setUp(): void
    {
        $this->source = new Source(Uuid::v7()->toRfc4122(), 'csv_everwin', 'Export CSV de test');
        $this->entityManager()->persist($this->source);
        $this->entityManager()->flush();
        $ecriture = self::getContainer()->get(EcritureDonnees::class);
        $ecriture->appliquer($this->source, TypeObjet::Clients, JeuDeDonnees::clients());
        $ecriture->appliquer($this->source, TypeObjet::Collaborateurs, JeuDeDonnees::collaborateurs());
        $ecriture->appliquer($this->source, TypeObjet::Projets, JeuDeDonnees::projets());
        $ecriture->appliquer($this->source, TypeObjet::Lots, JeuDeDonnees::lots());
        $this->nettoyerLeStockage();
    }

    protected function tearDown(): void
    {
        $this->nettoyerLeStockage();
        parent::tearDown();
    }

    // CA-1 : rejeu à l'identique => même import, rien n'est réécrit (aucune ligne touchée), statut « déjà appliqué ».
    public function testRejouerLeMemeLotNEcritRienEtLeMarqueDejaApplique(): void
    {
        $csv = JeuDeDonnees::csv(JeuDeDonnees::temps(20));
        $premier = $this->deposer($csv);
        $this->traiterLaFile();
        $versions = $this->versionsDesTemps();

        $second = $this->deposer($csv);
        $this->traiterLaFile();

        self::assertSame($premier, $second);
        self::assertSame(StatutImport::DejaApplique->value, $this->connexion()->fetchOne('SELECT statut FROM import'));
        self::assertSame(1, $this->compter('import'));
        self::assertSame(20, $this->compter('temps'));
        self::assertSame($versions, $this->versionsDesTemps(), 'Aucune ligne n\'a été réécrite.');
    }

    // CA-2 : un lot corrigé n'écrit que les lignes qui ont changé.
    public function testUnLotCorrigeNeMetAJourQueLesLignesModifiees(): void
    {
        $lignes = JeuDeDonnees::temps(20);
        $this->deposer(JeuDeDonnees::csv($lignes));
        $this->traiterLaFile();
        $avant = $this->versionsDesTemps();
        $lignes[0] = new LigneImport(2, array_replace($lignes[0]->valeurs, ['jours' => '0.75']));
        $lignes[7] = new LigneImport(9, array_replace($lignes[7]->valeurs, ['jours' => '1']));

        $this->deposer(JeuDeDonnees::csv(array_values($lignes)));
        $this->traiterLaFile();

        $apres = $this->versionsDesTemps();
        self::assertCount(20, $apres);
        $modifiees = array_keys(array_filter($apres, static fn(string $version, string $cle): bool => $version !== $avant[$cle], ARRAY_FILTER_USE_BOTH));
        self::assertSame(['T1', 'T8'], $modifiees);
        self::assertSame('0.75', $this->connexion()->fetchOne("SELECT jours FROM temps WHERE cle_source = 'T1'"));
        self::assertSame(2, $this->compter('import'));
    }

    // CA-3 : après correspondance, le rejeu ajoute les lignes reliées sans dupliquer les autres.
    public function testRejouerApresCorrespondanceAjouteLesLignesReliees(): void
    {
        $lignes = JeuDeDonnees::temps(5);
        $lignes[4] = new LigneImport(6, array_replace($lignes[4]->valeurs, ['collaborateur' => 'C999']));
        $csv = JeuDeDonnees::csv(array_values($lignes));
        $import = $this->deposer($csv);
        $this->traiterLaFile();
        self::assertSame(4, $this->compter('temps'));
        $versions = $this->versionsDesTemps();
        $collaborateur = $this->connexion()->fetchOne('SELECT id FROM collaborateur');
        self::assertIsString($collaborateur);
        $this->entityManager()->persist(new Correspondance(Uuid::v7()->toRfc4122(), $this->source, TypeObjet::Collaborateurs, 'C999', $collaborateur, 'admin', new \DateTimeImmutable()));
        $this->entityManager()->flush();

        $rejeu = $this->deposer($csv);
        $this->traiterLaFile();

        self::assertSame($import, $rejeu);
        self::assertSame(5, $this->compter('temps'));
        self::assertSame(StatutImport::Applique->value, $this->connexion()->fetchOne('SELECT statut FROM import'));
        self::assertSame(array_intersect_key($this->versionsDesTemps(), $versions), $versions, 'Les 4 premières lignes n\'ont pas été réécrites.');
        self::assertSame([true], $this->connexion()->fetchFirstColumn('SELECT resolue FROM anomalie'));
        self::assertSame([], glob($this->dossier() . '/*') ?: [], 'Plus d\'anomalie ouverte : le fichier est libéré.');
    }

    private function deposer(string $csv): string
    {
        $chemin = tempnam(sys_get_temp_dir(), 'rejeu') ?: throw new \RuntimeException('tempnam');
        file_put_contents($chemin, $csv);
        try {
            return self::getContainer()->get(DeposerFichierHandler::class)(new DeposerFichier('csv_everwin', 'temps', $chemin));
        } finally {
            unlink($chemin);
        }
    }

    /** Joue ce que ferait le worker pour les messages envoyés depuis le dernier appel. */
    private function traiterLaFile(): void
    {
        $transport = self::getContainer()->get('test.messenger.transport.async');
        self::assertInstanceOf(InMemoryTransport::class, $transport);
        $handler = self::getContainer()->get(ImporterLotHandler::class);
        $messages = $transport->getSent();
        foreach (\array_slice($messages, $this->traites) as $enveloppe) {
            $message = $enveloppe->getMessage();
            // Un import appliqué demande aussi le recalcul des alertes (US-016) : ce message n'est pas celui de l'import.
            $message instanceof ImporterLot && $handler($message);
        }
        $this->traites = \count($messages);
    }

    /** @return array<string, string> cle_source => version physique de la ligne (xmin change à chaque écriture) */
    private function versionsDesTemps(): array
    {
        /** @var array<string, string> $versions */
        $versions = $this->connexion()->fetchAllKeyValue('SELECT cle_source, xmin::text FROM temps ORDER BY cle_source');

        return $versions;
    }

    private function dossier(): string
    {
        return \dirname(__DIR__, 3) . '/var/imports/test' . (getenv('TEST_TOKEN') ?: '');
    }

    private function nettoyerLeStockage(): void
    {
        foreach (glob($this->dossier() . '/*') ?: [] as $fichier) {
            unlink($fichier);
        }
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
