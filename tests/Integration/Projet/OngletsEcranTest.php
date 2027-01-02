<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-064 CA-1, CA-3, CA-4 : une barre d'onglets commune aux cinq pages, navigation étiquetée avec aria-current (une page par onglet).
final class OngletsEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const ONGLETS = ['Synthèse', 'Staffing', 'Temps', 'Point hebdomadaire', 'Échéancier'];

    private KernelBrowser $client;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->projet = (new BaseProjets(self::getContainer()->get(Connection::class)))->creerProjet('camille-cp', '100000', '135');
    }

    /** @return iterable<string, array{string, string}> */
    public static function pages(): iterable
    {
        yield 'synthèse' => ['', 'Synthèse'];
        yield 'staffing' => ['/staffing', 'Staffing'];
        yield 'temps' => ['/temps', 'Temps'];
        yield 'point hebdomadaire' => ['/point-hebdomadaire', 'Point hebdomadaire'];
        yield 'échéancier' => ['/echeancier', 'Échéancier'];
    }

    #[DataProvider('pages')]
    public function testLeChefDeProjetVoitCinqOngletsEtLOngletCourantEstMarque(string $chemin, string $courant): void
    {
        $this->connecter('camille-cp');
        $this->client->request('GET', '/projets/' . $this->projet . $chemin);

        self::assertResponseIsSuccessful();
        $barre = $this->client->getCrawler()->filter('nav[aria-label="Sections du projet"]');
        self::assertCount(1, $barre);
        $liens = $barre->filter('a');
        self::assertSame(self::ONGLETS, $liens->each(static fn($n): string => trim($n->text())));
        $actifs = $barre->filter('a[aria-current="page"]');
        self::assertCount(1, $actifs);
        self::assertSame($courant, trim($actifs->text()));
        self::assertCount(0, $this->client->getCrawler()->filter('[role="tablist"]'));
    }

    public function testLesOngletsPointentVersLesCinqPages(): void
    {
        $this->connecter('camille-cp');
        $this->client->request('GET', '/projets/' . $this->projet);

        $hrefs = $this->client->getCrawler()->filter('nav[aria-label="Sections du projet"] a')->each(static fn($n): string => (string) $n->attr('href'));
        $base = '/projets/' . $this->projet;
        self::assertSame([$base, $base . '/staffing', $base . '/temps', $base . '/point-hebdomadaire', $base . '/echeancier'], $hrefs);
    }

    #[DataProvider('pages')]
    public function testLeFilDArianeNommeLOnglet(string $chemin, string $courant): void
    {
        $this->connecter('camille-cp');
        $this->client->request('GET', '/projets/' . $this->projet . $chemin);

        $fil = $this->client->getCrawler()->filter('nav[aria-label="Fil d’Ariane"]');
        self::assertCount(1, $fil);
        $fin = $fil->filter('[aria-current="page"]');
        self::assertSame('Synthèse' === $courant ? 'Projet 1' : $courant, trim($fin->text()));
    }

    public function testLeDirecteurNaPasLOngletDuPointHebdomadaire(): void
    {
        $this->connecter('dominique-dp');
        $this->client->request('GET', '/projets/' . $this->projet . '/temps');

        self::assertResponseIsSuccessful();
        $liens = $this->client->getCrawler()->filter('nav[aria-label="Sections du projet"] a')->each(static fn($n): string => trim($n->text()));
        self::assertSame(['Synthèse', 'Staffing', 'Temps', 'Échéancier'], $liens);
    }

    public function testLaSyntheseNePorteQueLesOngletsPourLesTempsEtLeStaffing(): void
    {
        $this->connecter('camille-cp');
        $this->client->request('GET', '/projets/' . $this->projet);

        $page = $this->client->getCrawler();
        self::assertStringNotContainsString('Voir le détail des temps', $page->text());
        self::assertCount(0, $page->filter('.fiche__liens a[data-sous-ecran="temps"]'));
        self::assertCount(1, $page->filter('a[data-sous-ecran="reste-a-faire"]'));
        self::assertCount(1, $page->filter('nav[aria-label="Sections du projet"] a[data-sous-ecran="temps"]'));
    }

    public function testLeSousEcranHorsOngletGardeSonRetourALaFiche(): void
    {
        $this->connecter('camille-cp');
        $this->client->request('GET', '/projets/' . $this->projet . '/notes');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->client->getCrawler()->filter('a[data-retour-fiche]'));
    }

    private function connecter(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
    }
}
