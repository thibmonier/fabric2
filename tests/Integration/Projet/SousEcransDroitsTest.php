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

// US-040 CA-2 : les cinq sous-écrans de la fiche suivent les droits de la fiche (même ProjetVoter que l'API) et renvoient à elle.
final class SousEcransDroitsTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    /** @return iterable<string, array{string, string}> */
    public static function sousEcrans(): iterable
    {
        yield 'reste à faire' => ['reste-a-faire', 'Reste à faire'];
        yield 'notes' => ['notes', 'Notes et décisions'];
        yield 'échéancier' => ['echeancier', 'Échéancier'];
        yield 'staffing' => ['staffing', 'Staffing'];
        yield 'arbitrage' => ['arbitrage', 'Demande d\'arbitrage'];
    }

    #[DataProvider('sousEcrans')]
    public function testLeChefDuProjetOuvreLeSousEcranEtRevientALaFiche(string $chemin, string $titre): void
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', '135');
        $this->connecter('camille-cp');

        $this->client->request('GET', '/projets/' . $projet . '/' . $chemin);

        self::assertResponseIsSuccessful();
        self::assertStringContainsString($titre, $this->client->getCrawler()->filter('h1')->text());
        $retour = $this->client->getCrawler()->filter('a[data-retour-fiche]');
        self::assertSame('/projets/' . $projet, $retour->attr('href'));
        // Onglets (US-064) : le lien de retour est le nom du projet dans le fil d'Ariane ; les autres sous-écrans gardent « Retour à la fiche ».
        $parOnglet = \in_array($chemin, ['staffing', 'echeancier'], true);
        self::assertStringContainsString($parOnglet ? 'Projet 1' : 'Retour à la fiche', $retour->text());
        if (!$parOnglet) {
            self::assertSame('←', $retour->filter('[aria-hidden=true]')->text());
        }
    }

    /** @return iterable<string, array{string}> */
    public static function chemins(): iterable
    {
        foreach (self::sousEcrans() as $nom => [$chemin]) {
            yield $nom => [$chemin];
        }
    }

    #[DataProvider('chemins')]
    public function testLeDirecteurVoitLeSousEcranDeTousLesProjets(string $chemin): void
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', '135');
        $this->connecter('dominique-dp');

        $this->client->request('GET', '/projets/' . $projet . '/' . $chemin);

        self::assertResponseIsSuccessful();
    }

    #[DataProvider('chemins')]
    public function testUnChefDeProjetHorsPerimetreVoit404(string $chemin): void
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', '135');
        $this->connecter('alex-cp');

        $this->client->request('GET', '/projets/' . $projet . '/' . $chemin);

        self::assertResponseStatusCodeSame(404);
    }

    #[DataProvider('chemins')]
    public function testUnProjetInconnuEstIntrouvable(string $chemin): void
    {
        $this->connecter('camille-cp');

        $this->client->request('GET', '/projets/01a2c867-0acd-7b89-a32f-e1e271014467/' . $chemin);

        self::assertResponseStatusCodeSame(404);
    }

    private function connecter(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
    }
}
