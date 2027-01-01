<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Statistiques\Application\ConsulterRessources\ConsulterRessourcesHandler;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-008 (démo) : `doctrine:fixtures:load --group=jeu-fictif --append` importe fixtures/csv et saisit quelques restes à faire,
// pour que la fiche d'un projet de la demo montre un atterrissage et les deux marges.
final class JeuFictifFixturesTest extends KernelTestCase
{
    use ResetDatabase;

    public function testLeJeuFictifEstImporteAvecDesRestesAFaireEtLesFichesDemontrentLesCinqCas(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);

        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(*) FROM projet'));
        self::assertGreaterThanOrEqual(4, $connexion->fetchOne('SELECT COUNT(DISTINCT l.projet_id) FROM reste_a_faire r JOIN lot l ON l.id = r.lot_id'));
        self::assertSame(0, $connexion->fetchOne('SELECT COUNT(*) FROM anomalie'));
        self::assertSame(24, $connexion->fetchOne('SELECT COUNT(*) FROM echeance'));
        self::assertGreaterThan(250, $connexion->fetchOne('SELECT COUNT(*) FROM affectation'));
        self::assertSame(8, $connexion->fetchOne('SELECT COUNT(*) FROM absence'));
        // les fichiers du dépôt ne sont jamais supprimés par le traitement de l'import
        foreach (['01-clients', '02-collaborateurs', '03-projets', '04-lots', '05-temps', '06-couts-profil', '07-echeances', '08-affectations', '09-absences'] as $fichier) {
            self::assertFileExists(\dirname(__DIR__, 3) . '/fixtures/csv/' . $fichier . '.csv');
        }
    }

    // US-053 : « Poids des clients » ne doit pas dire « 4 clients font 100 % » : six clients portent un contrat actif, sans doublon au rechargement.
    public function testLeJeuFictifPorteDesContratsActifsChezSixClientsSansDoublonAuRechargement(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);

        self::assertSame(6, $connexion->fetchOne('SELECT COUNT(DISTINCT client_id) FROM projet WHERE montant_contrat IS NOT NULL'));

        $this->charger(sources: false);

        self::assertSame(6, $connexion->fetchOne('SELECT COUNT(*) FROM client'));
        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(*) FROM projet'));
    }

    public function testRechargerLeJeuNeDuppliquePasLesRestesAFaire(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);
        $premier = $connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire');

        $this->charger(sources: false);

        self::assertSame($premier, $connexion->fetchOne('SELECT COUNT(*) FROM reste_a_faire'));
        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(*) FROM projet'));
    }

    public function testLeJeuFictifDonneUnProchainJalonAuxProjetsSuivisSansDoublonAuRechargement(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);

        // US-013 : sans jalon, le point hebdomadaire désactive la confiance ; la démonstration en a besoin
        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM jalon'));

        $this->charger(sources: false);

        self::assertSame(12, $connexion->fetchOne('SELECT COUNT(*) FROM jalon'));
    }

    public function testLeJeuFictifDeclareDesBesoinsSurTroisProjetsSansDoublonAuRechargement(): void
    {
        $this->charger();
        $connexion = self::getContainer()->get(Connection::class);

        self::assertSame(3, $connexion->fetchOne('SELECT COUNT(DISTINCT projet_id) FROM besoin'));
        self::assertSame(['ferme', 'probable'], $connexion->fetchFirstColumn('SELECT DISTINCT certitude FROM besoin ORDER BY certitude'));

        $this->charger(sources: false);

        self::assertSame(3, $connexion->fetchOne('SELECT COUNT(*) FROM besoin'));
    }

    public function testLeJeuFictifMontreSurLEcranStaffingDesLibresDesSousChargesDesSurchargesEtDesProvisoires(): void
    {
        $this->charger();

        $handler = self::getContainer()->get(ConsulterRessourcesHandler::class);
        $ressources = $handler();

        $statuts = array_merge(...array_map(static fn($p): array => array_map(static fn($c): string => $c->statut->value, $p->cellules), $ressources->personnes));
        foreach (['libre', 'sous_charge', 'surcharge', 'conges'] as $attendu) {
            self::assertContains($attendu, $statuts, $attendu);
        }
        self::assertGreaterThan(0, $ressources->provisoires->nombre);
        self::assertTrue($ressources->besoins->declare);
        self::assertGreaterThan(0, \count($ressources->actions));
    }

    private function charger(bool $sources = true): void
    {
        $manager = self::getContainer()->get(EntityManagerInterface::class);
        if ($sources) {
            (new SourcesFixtures())->load($manager);
        }
        $jeu = self::getContainer()->get(JeuFictifFixtures::class);
        $jeu->load($manager);
    }
}
