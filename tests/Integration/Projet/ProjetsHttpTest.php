<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceAdapter;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Infrastructure\Doctrine\DbalProjetLecture;
use App\Projet\Infrastructure\Doctrine\PerimetreExtension;
use App\Projet\Presentation\Web\JoursExtension;
use App\Shared\Domain\PerimetreProjets;
use App\Tests\Support\Projet\JeuFictif;
use Doctrine\DBAL\Configuration;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Logging\Middleware;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\AbstractLogger;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// Droits, périmètre, consommé et coût en requêtes de la liste et de la page projet, à l'écran et par l'API (CA-1 à CA-5).
final class ProjetsHttpTest extends WebTestCase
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
        $conteneur = self::getContainer();
        (new JeuFictif(
            $conteneur->get(EntityManagerInterface::class),
            $conteneur->get(ImportRepository::class),
            $conteneur->get(SourceAdapter::class),
            $conteneur->get(EcritureDonnees::class),
        ))->charger();
    }

    public function testLeChefDeProjetVoitSesTroisProjetsAvecLeConsomme(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/projets?tri=nom');

        self::assertResponseIsSuccessful();
        $lignes = $this->client->getCrawler()->filter('[data-projet]');
        self::assertCount(3, $lignes);
        self::assertSame(['Application mobile', 'Migration vers le cloud', 'Refonte du portail'], $lignes->filter('th a')->each(static fn($lien): string => $lien->text()));
        $affiches = $lignes->each(static fn($ligne): array => [(string) $ligne->attr('data-projet'), $ligne->filter('[data-consomme]')->text()]);
        foreach ($affiches as [$id, $consomme]) {
            self::assertSame($this->enFrancais($this->consommeEnBase($id)), $consomme);
        }
    }

    public function testLeDirecteurVoitLesDouzeProjets(): void
    {
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/projets');

        self::assertCount(12, $this->client->getCrawler()->filter('[data-projet]'));
    }

    public function testLaListeSeTrieParConsommeDansLesDeuxSens(): void
    {
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/projets?tri=consomme&ordre=desc');
        $decroissant = $this->client->getCrawler()->filter('[data-consomme]')->each(static fn($cellule): string => $cellule->text());
        $this->client->request('GET', '/projets?tri=consomme&ordre=asc');
        $croissant = $this->client->getCrawler()->filter('[data-consomme]')->each(static fn($cellule): string => $cellule->text());

        self::assertSame(array_reverse($croissant), $decroissant);
        self::assertSame('descending', $this->enteteTrie('/projets?tri=consomme&ordre=desc'));
        // Le client est la sous-ligne de la colonne Projet (maquette) : il se trie par l'URL, sans en-tête propre.
        $this->client->request('GET', '/projets?tri=client');
        $clients = $this->client->getCrawler()->filter('th[scope=row] .sous-ligne')->each(static fn($client): string => $client->text());
        $tries = $clients;
        sort($tries);
        self::assertSame($tries, $clients);
    }

    public function testUnTriInconnuRetombeSurLaDeriveDecroissante(): void
    {
        $this->ouvrirSession('dominique-dp');

        self::assertSame('descending', $this->enteteTrie('/projets?tri=n-importe-quoi'));
        self::assertSame('descending', $this->enteteTrie('/projets'));
    }

    // Le profileur n'est pas disponible en test : une connexion jumelle compte les requêtes SQL de la lecture partagée par l'écran et l'API.
    public function testLaListeCoute15RequetesAuPlus(): void
    {
        $compteur = new class extends AbstractLogger {
            public int $requetes = 0;

            public function log(mixed $level, string|\Stringable $message, array $context = []): void
            {
                if (str_starts_with((string) $message, 'Executing')) {
                    ++$this->requetes;
                }
            }
        };
        $connexion = DriverManager::getConnection($this->parametres(), (new Configuration())->setMiddlewares([new Middleware($compteur)]));

        $projets = (new DbalProjetLecture($connexion, new PerimetreExtension()))->lister(PerimetreProjets::tous(), ColonneTri::Nom, false);

        self::assertCount(12, $projets);
        self::assertLessThanOrEqual(15, $compteur->requetes);
        self::assertSame(1, $compteur->requetes);
    }

    public function testLaRechercheFiltreSurLeNomEtLeClientSansCasseNiJokers(): void
    {
        $lecture = new DbalProjetLecture($this->connexion(), new PerimetreExtension());
        $noms = static fn(array $projets): array => array_values(array_map(static fn(mixed $projet): string => $projet instanceof ProjetConsomme ? $projet->nom : '', $projets));

        self::assertSame(['Refonte du portail'], $noms($lecture->lister(PerimetreProjets::tous(), ColonneTri::Nom, false, 'PORTAIL')));
        self::assertSame(['API partenaires', 'Intranet RH', 'Refonte du portail'], $noms($lecture->lister(PerimetreProjets::tous(), ColonneTri::Nom, false, 'client alpha')), 'Client Alpha porte aussi PRJ-008 depuis US-053 (six clients sous contrat).');
        self::assertSame([], $lecture->lister(PerimetreProjets::tous(), ColonneTri::Nom, false, '%'));
        self::assertSame([], $lecture->lister(PerimetreProjets::tous(), ColonneTri::Nom, false, '_'));
        self::assertCount(12, $lecture->lister(PerimetreProjets::tous(), ColonneTri::Nom, false, ''));
        self::assertCount(3, $lecture->lister(PerimetreProjets::deChefDeProjet('camille-cp'), ColonneTri::Nom, false, 'e'));
    }

    public function testUnPerimetreVideNeRenvoieAucunProjet(): void
    {
        $lecture = new DbalProjetLecture($this->connexion(), new PerimetreExtension());

        self::assertSame([], $lecture->lister(PerimetreProjets::aucun(), ColonneTri::Nom, false));
        self::assertCount(3, $lecture->lister(PerimetreProjets::deChefDeProjet('camille-cp'), ColonneTri::Nom, false));
    }

    public function testLeChefDeProjetEstRefuseSurLeProjetDUnAutreParLEcranEtParLApi(): void
    {
        $this->ouvrirSession('camille-cp');
        $autre = $this->idDuProjetDe('alex-cp');

        $this->client->request('GET', '/projets/' . $autre);
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/v1/projets/' . $autre, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testLeChefDeProjetOuvreSonProjetParLEcranEtParLApi(): void
    {
        $this->ouvrirSession('camille-cp');
        $id = $this->idDuProjetDe('camille-cp');

        $this->client->request('GET', '/projets/' . $id);
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Application mobile');

        $this->client->request('GET', '/api/v1/projets/' . $id, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        self::assertSame($this->consommeEnBase($id), $this->json()['consomme']);
    }

    public function testUnProjetInconnuOuMalFormeRepond404(): void
    {
        $this->ouvrirSession('dominique-dp');

        foreach (['018f0000-0000-7000-8000-000000000000', 'pas-un-uuid'] as $id) {
            $this->client->request('GET', '/projets/' . $id);
            self::assertResponseStatusCodeSame(404);
            $this->client->request('GET', '/api/v1/projets/' . $id, server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(404);
            self::assertResponseHeaderSame('content-type', 'application/problem+json');
        }
    }

    public function testLAdministrateurNAPasAccesAuxProjets(): void
    {
        $this->ouvrirSession('admin');

        foreach (['/projets', '/projets/' . $this->idDuProjetDe('camille-cp')] as $chemin) {
            $this->client->request('GET', $chemin);
            self::assertResponseStatusCodeSame('/projets' === $chemin ? 403 : 404);
        }
        $this->client->request('GET', '/api/v1/projets', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testSansSessionLApiRepond401EtLEcranRenvoieVersLaConnexion(): void
    {
        $this->client->request('GET', '/api/v1/projets', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');

        $this->client->request('GET', '/projets');
        self::assertResponseRedirects('/connexion');
    }

    /** @return array{driver: 'pdo_pgsql', host: string, port: int, user: string, password: string, dbname: string} */
    private function parametres(): array
    {
        /** @var array{driver: 'pdo_pgsql', host: string, port: int, user: string, password: string, dbname: string} $parametres */
        $parametres = ['driver' => 'pdo_pgsql'] + $this->connexion()->getParams();

        return $parametres;
    }

    private function ouvrirSession(string $code): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $code]);
        self::assertResponseStatusCodeSame(201);
    }

    private function enteteTrie(string $chemin): string
    {
        $this->client->request('GET', $chemin);

        return (string) $this->client->getCrawler()->filter('th[aria-sort]')->attr('aria-sort');
    }

    /** @return array<string, mixed> */
    private function json(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    private function idDuProjetDe(string $chef): string
    {
        $id = $this->connexion()->fetchOne('SELECT id FROM projet WHERE chef_projet_code = :c ORDER BY nom LIMIT 1', ['c' => $chef]);
        self::assertIsString($id);

        return $id;
    }

    private function consommeEnBase(string $id): string
    {
        $somme = $this->connexion()->fetchOne('SELECT CAST(COALESCE(SUM(jours), 0) AS NUMERIC(10, 2)) FROM temps WHERE projet_id = :id', ['id' => $id]);
        self::assertIsString($somme);

        return $somme;
    }

    private function enFrancais(string $jours): string
    {
        return JoursExtension::afficher($jours) . ' j';
    }

    private function connexion(): Connection
    {
        return self::getContainer()->get(Connection::class);
    }
}
