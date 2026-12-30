<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseAlertes;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-017 CA-5 et US-016 : GET /api/v1/alertes, /alertes/{id} et /accueil ; mêmes handlers et mêmes voters que l'écran, erreurs RFC 9457.
final class AlertesApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseAlertes $alertes;
    private string $a;
    private string $b;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $connexion = self::getContainer()->get(Connection::class);
        $projets = new BaseProjets($connexion);
        $this->alertes = new BaseAlertes($connexion);
        $this->a = $projets->creerProjet('camille-cp', '100000', '100');
        $this->b = $projets->creerProjet('camille-cp', '100000', '100');
    }

    public function testLaListeDesAlertesOuvertesEstTrieeEtExpliquee(): void
    {
        $ids = $this->alertes->huit($this->a, $this->b);
        $this->session('camille-cp');

        $liste = $this->json('/api/v1/alertes');

        self::assertSame($ids, array_map(static fn($a): mixed => \is_array($a) ? $a['id'] : null, $liste));
        $premiere = $liste[0];
        self::assertIsArray($premiere);
        self::assertSame(['derive_budget', 'rouge', '12.50', '10.00', 'pct'], [$premiere['regle'], $premiere['niveau'], $premiere['valeur'], $premiere['seuil'], $premiere['unite']]);
        self::assertSame('Dérive du budget', $premiere['regleLibelle']);
        self::assertSame('+12,50 %', $premiere['valeurTexte']);
        self::assertSame('Critique à 10 %', $premiere['seuilTexte']);
        self::assertSame(['code' => 'reste_a_faire', 'libelle' => 'Revoir le reste à faire'], $premiere['action']);
    }

    public function testLeDetailEstRefuseSurLAlerteDUnAutreProjet(): void
    {
        $autre = (new BaseProjets(self::getContainer()->get(Connection::class)))->creerProjet('alex-cp', '100000', '100');
        $id = $this->alertes->ouvrir($autre, 'derive_budget', 'rouge', '2027-01-03');
        $this->session('camille-cp');

        $this->client->request('GET', '/api/v1/alertes/' . $id, server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testLeDetailDUneAlerteDeSonPerimetreEtUneAlerteInconnue(): void
    {
        $id = $this->alertes->ouvrir($this->a, 'derive_budget', 'rouge', '2027-01-03');
        $this->session('camille-cp');

        $detail = $this->json('/api/v1/alertes/' . $id);
        self::assertSame($id, $detail['id']);
        self::assertSame('Le projet est rouge tant que l\'alerte est ouverte : un statut vert saisi avec justification ne la masque pas.', $detail['effet']);

        $this->client->request('GET', '/api/v1/alertes/0194f1c2-ffff-7000-8000-000000000001', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testLAccueilDuChefDeProjetDonneLesCinqAlertesPrioritaires(): void
    {
        $ids = $this->alertes->huit($this->a, $this->b);
        $this->session('camille-cp');

        $accueil = $this->json('/api/v1/accueil');

        self::assertSame('chef_de_projet', $accueil['profil']);
        self::assertSame(2, $accueil['projets']);
        self::assertIsArray($accueil['alertes']);
        self::assertSame(8, $accueil['alertes']['total']);
        self::assertSame(\array_slice($ids, 0, 5), array_map(static fn($a): mixed => \is_array($a) ? $a['id'] : null, $accueil['alertes']['alertes']));
    }

    public function testSansSessionOuSansPerimetreLApiRefuse(): void
    {
        $this->client->request('GET', '/api/v1/alertes', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(401);

        $this->session('admin');
        $this->client->request('GET', '/api/v1/alertes', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    private function session(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }

    /** @return array<mixed> */
    private function json(string $chemin): array
    {
        $this->client->request('GET', $chemin, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        return $donnees;
    }
}
