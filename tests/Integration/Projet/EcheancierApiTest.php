<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Application\Echeancier\RecalculerEcheancesHandler;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-009 : GET /api/v1/projets/{id}/echeances (CA-1 à CA-4, droits ProjetVoter, masquage des montants US-008, erreurs RFC 9457).
/**
 * @phpstan-type Echeance array{id: string, libelle: string, datePrevue: string, montant: ?string, statut: string, statutLibelle: string, dateFacturation: ?string, retardJours: int, niveau: ?string}
 * @phpstan-type Alerte array{niveau: string, echeanceId: string, libelle: string, datePrevue: string, montant: ?string, retardJours: int, seuilJours: int, message: string}
 * @phpstan-type Echeancier array{id: string, echeances: list<Echeance>, alerte: ?Alerte, totaux: array{montantTotal: ?string, montantFacture: ?string, montantEncaisse: ?string}, raisonMasquage: ?string}
 */
final class EcheancierApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private CasMarges $cas;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->cas = new CasMarges($this->base);
    }

    public function testLesEcheancesSontListeesParDateAvecMontantStatutEtRetard(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->base->ajouterEcheance($projet, 'Avancement', self::jour('-40 days'), '14400', 'facturee', self::jour('-39 days'));
        $this->base->ajouterEcheance($projet, 'Commande', self::jour('-100 days'), '21600', 'encaissee', self::jour('-99 days'));
        $this->base->ajouterEcheance($projet, 'Solde', self::jour('+60 days'), '130.5', 'a_facturer');
        $this->ouvrirSession('camille-cp');

        $echeancier = $this->echeancier($projet);

        self::assertSame($projet, $echeancier['id']);
        self::assertSame(['Commande', 'Avancement', 'Solde'], array_column($echeancier['echeances'], 'libelle'));
        self::assertSame(['21600.00', '14400.00', '130.50'], array_column($echeancier['echeances'], 'montant'));
        self::assertSame(['encaissee', 'facturee', 'a_facturer'], array_column($echeancier['echeances'], 'statut'));
        self::assertSame(['Encaissée', 'Facturée', 'À facturer'], array_column($echeancier['echeances'], 'statutLibelle'));
        self::assertSame([0, 0, 0], array_column($echeancier['echeances'], 'retardJours'));
        self::assertNull($echeancier['alerte']);
        self::assertSame(['montantTotal' => '36130.50', 'montantFacture' => '36000.00', 'montantEncaisse' => '21600.00'], $echeancier['totaux']);
        self::assertNull($echeancier['raisonMasquage']);
    }

    public function testUneEcheanceNonFactureeDepasseeDe6JoursCreeUneAlerteOrange(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $id = $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-6 days'), '14400');
        $this->ouvrirSession('camille-cp');
        $this->recalculer($projet);

        $echeancier = $this->echeancier($projet);

        $alerte = $echeancier['alerte'];
        self::assertIsArray($alerte);
        self::assertSame('orange', $alerte['niveau']);
        self::assertSame($id, $alerte['echeanceId']);
        self::assertSame(6, $alerte['retardJours']);
        self::assertSame(5, $alerte['seuilJours']);
        self::assertSame('Échéance non facturée : 6 jours pour un seuil à surveiller de 5 jours.', $alerte['message']);
        self::assertSame('orange', $echeancier['echeances'][0]['niveau']);
        self::assertSame(1, $this->alertes('orange'), 'L\'alerte est enregistrée une fois.');
        $this->echeancier($projet);
        self::assertSame(1, $this->alertes('orange'), 'Relire ne duplique pas l\'alerte.');
    }

    public function testElleDevientRougeA16JoursPuisEstCloseUneFoisFacturee(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $id = $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-16 days'), '14400');
        $this->ouvrirSession('camille-cp');
        $this->recalculer($projet);

        self::assertSame('rouge', $this->echeancier($projet)['echeances'][0]['niveau']);

        self::getContainer()->get(Connection::class)->update('echeance', ['statut' => 'facturee', 'date_facturation' => self::jour('-1 day')], ['id' => $id]);
        $this->recalculer($projet);
        $echeancier = $this->echeancier($projet);

        self::assertNull($echeancier['alerte']);
        self::assertSame(0, $this->alertes('rouge'));
        self::assertSame(1, self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM alerte WHERE close_le IS NOT NULL'));
    }

    /** Le recalcul est déclenché par les événements (import, saisie), jamais par la lecture. */
    private function recalculer(string $projet): void
    {
        (self::getContainer()->get(RecalculerEcheancesHandler::class))($projet);
    }

    public function testUnProjetSansEcheanceDonneUneListeVide(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->ouvrirSession('camille-cp');

        $echeancier = $this->echeancier($projet);

        self::assertSame([], $echeancier['echeances']);
        self::assertNull($echeancier['alerte']);
        self::assertNull($echeancier['totaux']['montantTotal']);
    }

    public function testLeDirecteurVoitLesEcheancesDeTousLesProjets(): void
    {
        [$projet] = $this->cas->avecPersonnes(6, chef: 'alex-cp');
        $this->base->ajouterEcheance($projet, 'Commande', self::jour('+10 days'), '1000');
        $this->ouvrirSession('dominique-dp');

        self::assertCount(1, $this->echeancier($projet)['echeances']);
    }

    public function testLesMontantsSontMasquesAvecLaRaisonQuandLaMargeEstMasquee(): void
    {
        [$projet] = $this->cas->avecPersonnes(2);
        $this->base->ajouterEcheance($projet, 'Revue trimestrielle', self::jour('-8 days'), '14400');
        $this->ouvrirSession('camille-cp');

        $echeancier = $this->echeancier($projet);

        self::assertNull($echeancier['echeances'][0]['montant']);
        $alerte = $echeancier['alerte'];
        self::assertIsArray($alerte);
        self::assertNull($alerte['montant']);
        self::assertSame(['montantTotal' => null, 'montantFacture' => null, 'montantEncaisse' => null], $echeancier['totaux']);
        self::assertSame('Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d\'une personne.', $echeancier['raisonMasquage']);
        self::assertSame('orange', $alerte['niveau'], 'L\'alerte reste visible, sans euro.');
        self::assertStringNotContainsString('14400', (string) $this->client->getResponse()->getContent());
    }

    public function testLeChefDeProjetDUnAutreProjetEstRefuseEnProblemeRfc9457(): void
    {
        [$projet] = $this->cas->avecPersonnes(6, chef: 'alex-cp');
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/echeances', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
    }

    public function testLAdministrateurNEstPasDansLePerimetre(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/echeances', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
    }

    public function testSansSessionLApiRepond401(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/echeances', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUnProjetInconnuRepond404(): void
    {
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/api/v1/projets/0194f1c2-0000-7000-8000-000000000000/echeances', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(404);
    }

    /** @return Echeancier */
    private function echeancier(string $projet): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/echeances', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var Echeancier */
        return $donnees;
    }

    private function alertes(string $niveau): int
    {
        $nombre = self::getContainer()->get(Connection::class)->fetchOne('SELECT COUNT(*) FROM alerte WHERE close_le IS NULL AND niveau = :n', ['n' => $niveau]);

        return \is_int($nombre) ? $nombre : 0;
    }

    private static function jour(string $decalage): string
    {
        return (HorlogeFigee::relatif('today ' . $decalage))->format('Y-m-d');
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
