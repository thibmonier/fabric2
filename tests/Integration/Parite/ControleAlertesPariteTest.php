<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Application\ControlerAlertes\EtatControleAlertesHandler;
use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\ResultatControle;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-056 CA-2, CA-3, CA-5 : GET /api/v1/alertes/controle dit ce que le handler du bandeau dit (même EtatControleAlertesHandler), 403 pour le chef de projet (horloge figée au 16/12/2026 à 10:00).
final class ControleAlertesPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
    }

    public function testUnDernierControleReussiIlYA25HeuresEstEnRetard(): void
    {
        $this->enregistrer('2026-12-15T09:00:00+01:00', ResultatControle::Reussi);

        $corps = $this->lire('admin');

        self::assertTrue($corps['enRetard']);
        self::assertSame(25, $corps['heuresDeRetard']);
        self::assertIsArray($corps['dernier']);
        self::assertSame(['2026-12-15T09:00:00+01:00', 'reussi', 3, 0], [$corps['dernier']['termineLe'], $corps['dernier']['resultat'], $corps['dernier']['projetsEvalues'], $corps['dernier']['echecs']]);
        $etat = self::getContainer()->get(EtatControleAlertesHandler::class)();
        self::assertSame([$etat->enRetard, $etat->heuresDeRetard], [$corps['enRetard'], $corps['heuresDeRetard']]);
    }

    public function testUnDernierControleReussiIlYA2HeuresEstAJour(): void
    {
        $this->enregistrer('2026-12-16T08:00:00+01:00', ResultatControle::Reussi);

        $corps = $this->lire('dominique-dp');

        self::assertFalse($corps['enRetard']);
        self::assertNull($corps['heuresDeRetard']);
    }

    public function testUnControlePartielRecentNEstPasUnControleReussi(): void
    {
        $this->enregistrer('2026-12-15T08:00:00+01:00', ResultatControle::Reussi);
        $this->enregistrer('2026-12-16T09:00:00+01:00', ResultatControle::Partiel);

        $corps = $this->lire('admin');

        self::assertTrue($corps['enRetard']);
        self::assertIsArray($corps['dernier']);
        self::assertSame('partiel', $corps['dernier']['resultat']);
    }

    public function testSansControleLEtatEstEnRetardSansDateInventee(): void
    {
        $corps = $this->lire('admin');

        self::assertNull($corps['dernier']);
        self::assertTrue($corps['enRetard']);
        self::assertNull($corps['heuresDeRetard']);
    }

    public function testLeChefDeProjetEstRefuseEn403(): void
    {
        $this->session('camille-cp');

        $this->client->request('GET', '/api/v1/alertes/controle', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testSansSessionLAccesEstRefuseEn401(): void
    {
        $this->client->request('GET', '/api/v1/alertes/controle', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    private function enregistrer(string $termine, ResultatControle $resultat): void
    {
        $depot = self::getContainer()->get(ControlesAlertesRepository::class);
        $fin = new \DateTimeImmutable($termine);
        $depot->enregistrer(new ControleAlertes($depot->identifiantSuivant(), $fin->modify('-5 seconds'), $fin, 3, ResultatControle::Reussi === $resultat ? 0 : 1, $resultat));
    }

    /** @return array<string, mixed> */
    private function lire(string $profil): array
    {
        $this->session($profil);
        $this->client->request('GET', '/api/v1/alertes/controle', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $corps = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($corps);
        /** @var array<string, mixed> $corps */

        return $corps;
    }

    private function session(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
