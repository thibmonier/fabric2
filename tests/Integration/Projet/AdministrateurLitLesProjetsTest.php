<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-065, décision du PO du 02/01/2027 : l'administrateur lit les projets (liste, fiche, API) sans rien écrire ; ses règles de masquage (US-008) restent.
final class AdministrateurLitLesProjetsTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const RAISON = 'Masqué : les coûts sont réservés au directeur de projets.';

    private KernelBrowser $client;
    private BaseProjets $base;
    private CasMarges $cas;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->cas = new CasMarges($this->base);
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
    }

    public function testLaListeDesProjetsEstLueEnEcranEtEnApi(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);

        $this->client->request('GET', '/projets');
        self::assertResponseStatusCodeSame(200);
        self::assertSelectorExists('a[href="/projets/' . $projet . '"]');

        $this->client->request('GET', '/api/v1/projets', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(200);
        self::assertStringContainsString($projet, (string) $this->client->getResponse()->getContent());
    }

    public function testLaFicheNeProposeAucuneActionDEcriture(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);

        $this->client->request('GET', '/projets/' . $projet);

        self::assertResponseStatusCodeSame(200);
        self::assertSelectorNotExists('[data-action-point-hebdomadaire]');
        self::assertSelectorNotExists('[data-risque-ajouter]');
        self::assertSelectorNotExists('main form');
        self::assertSelectorTextContains('body', 'Voir les demandes');
    }

    public function testLesNotesLeStaffingEtLArbitrageSontEnLectureSeule(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);

        foreach (['/notes', '/staffing', '/arbitrage', '/reste-a-faire'] as $suffixe) {
            $this->client->request('GET', '/projets/' . $projet . $suffixe);
            self::assertResponseStatusCodeSame(200, $suffixe);
            self::assertSelectorNotExists('main form', $suffixe);
            self::assertSelectorNotExists('main textarea', $suffixe);
        }
    }

    public function testLaMargeEtLesMontantsRestentMasquesMemeAvecSixPersonnes(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(200);
        $indicateurs = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($indicateurs);
        self::assertIsArray($indicateurs['marges']);
        // La marge vendue (contrat moins coût prévu) ne dépend d'aucun coût individuel : elle reste visible pour tous les profils.
        self::assertIsArray($indicateurs['marges']['aTerminaison']);
        self::assertSame('masque', $indicateurs['marges']['aTerminaison']['statut']);
        self::assertNull($indicateurs['marges']['aTerminaison']['pourcentage']);
        self::assertSame(self::RAISON, $indicateurs['marges']['aTerminaison']['raison']);
        self::assertIsArray($indicateurs['marges']['ecart']);
        self::assertSame('masque', $indicateurs['marges']['ecart']['statut']);
    }

    public function testLesMontantsDeLEcheancierSontMasques(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->base->ajouterEcheance($projet, 'Revue', '2027-02-01', '14400');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/echeances', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(200);
        $echeancier = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($echeancier);
        self::assertSame(self::RAISON, $echeancier['raisonMasquage']);
        self::assertStringNotContainsString('14400', (string) $this->client->getResponse()->getContent());
    }

    public function testLAccueilDeLAdministrateurEtSonApiNeChangentPas(): void
    {
        $this->cas->avecPersonnes(6);

        $this->client->request('GET', '/api/v1/accueil', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/accueil');
        self::assertSelectorExists('[data-accueil=ADMIN]');
    }

    public function testLeMenuProposeLaListeDesProjetsSeulement(): void
    {
        $this->cas->avecPersonnes(6);

        $crawler = $this->client->request('GET', '/accueil');

        $libelles = $crawler->filter('nav a')->each(static fn($lien): string => trim($lien->text()));
        self::assertContains('Projets', $libelles);
        self::assertNotContains('Fiche projet', $libelles);
        self::assertNotContains('Staffing', $libelles);
        self::assertNotContains('Point hebdomadaire', $libelles);
    }

    /** Décision au plus sûr : la liste des alertes est un outil de pilotage, elle reste fermée à l'administrateur (403). */
    public function testLaListeDesAlertesResteFermee(): void
    {
        $this->cas->avecPersonnes(6);

        $this->client->request('GET', '/alertes');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/api/v1/alertes', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);
    }
}
