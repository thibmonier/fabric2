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
use Symfony\Component\Routing\RouterInterface;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-065 CA-1 à CA-5 : toute route portant un projet (écran et API) répond 404 hors périmètre, 200 au responsable, au directeur et (décision du PO du 02/01/2027) à l'administrateur en lecture ; l'administrateur n'écrit jamais (403).
final class RoutesProjetHorsPerimetreTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const INCONNU = '01a2c867-0acd-7b89-a32f-e1e271014467';

    private KernelBrowser $client;
    private BaseProjets $base;
    private string $projet;
    private string $lot;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->projet = $this->base->creerProjet('camille-cp', '100000', '135');
        $this->lot = $this->base->creerLot($this->projet, '100');
    }

    /**
     * Route nommée => [méthode, corps JSON|null]. Une route projet sans entrée ici fait échouer la suite.
     *
     * @return array<string, array{string, array<string, mixed>|null}>
     */
    private static function cas(): array
    {
        return [
            'projet_voir' => ['GET', null],
            'projet_point_hebdo' => ['GET', null],
            'projet_preparation_point' => ['GET', null],
            'projet_historique' => ['GET', null],
            'projet_reste_a_faire' => ['GET', null],
            'projet_notes' => ['GET', null],
            'projet_echeancier' => ['GET', null],
            'projet_staffing' => ['GET', null],
            'projet_temps' => ['GET', null],
            'projet_arbitrage' => ['GET', null],
            '_api_/projets/{id}_get' => ['GET', null],
            '_api_/projets/{id}/echeances_get' => ['GET', null],
            '_api_/projets/{id}/indicateurs_get' => ['GET', null],
            '_api_/projets/{id}/staffing_get' => ['GET', null],
            '_api_/projets/{id}/temps_get' => ['GET', null],
            '_api_/projets/{id}/points-hebdo/nouveau_get' => ['GET', null],
            '_api_/projets/{projetId}/arbitrages_get_collection' => ['GET', null],
            '_api_/projets/{projetId}/arbitrages_post' => ['POST', ['cause' => 'Quoi ?', 'options' => ['A', 'B'], 'echeance' => '2027-02-05']],
            '_api_/projets/{projetId}/besoins_get_collection' => ['GET', null],
            '_api_/projets/{projetId}/besoins_post' => ['POST', ['profil' => 'dev', 'joursParSemaine' => '2', 'du' => '2027-01-04', 'au' => '2027-01-29', 'certitude' => 'ferme']],
            '_api_/projets/{projetId}/besoins/{besoinId}_delete' => ['DELETE', null],
            '_api_/projets/{projetId}/notes_get_collection' => ['GET', null],
            '_api_/projets/{projetId}/notes_post' => ['POST', ['type' => 'note', 'texte' => 'Intrus']],
            '_api_/projets/{projetId}/points-hebdo_get_collection' => ['GET', null],
            '_api_/projets/{projetId}/points-hebdo_post' => ['POST', ['synthese' => 'Intrus']],
            '_api_/projets/{projetId}/points-hebdo/synthese_post' => ['POST', []],
            '_api_/projets/{projetId}/preparation-point_post' => ['POST', []],
            '_api_/projets/{projetId}/risques_get_collection' => ['GET', null],
            '_api_/projets/{projetId}/risques_post' => ['POST', ['libelle' => 'Intrus']],
            '_api_/projets/{projetId}/risques/{risqueId}/cloture_post' => ['POST', []],
            '_api_/lots/{lotId}/restes-a-faire_get_collection' => ['GET', null],
            '_api_/lots/{lotId}/restes-a-faire_post' => ['POST', ['jours' => '5']],
        ];
    }

    /** @return list<string> */
    private function routesProjet(): array
    {
        $noms = [];
        foreach (self::getContainer()->get(RouterInterface::class)->getRouteCollection() as $nom => $route) {
            if (1 === preg_match('#^(/api/v1)?/(projets|lots)/\{[^}]+\}#', $route->getPath())) {
                $noms[] = $nom;
            }
        }

        return $noms;
    }

    public function testToutesLesRoutesProjetOntUnCas(): void
    {
        $manquantes = array_values(array_diff($this->routesProjet(), array_keys(self::cas())));
        $obsoletes = array_values(array_diff(array_keys(self::cas()), $this->routesProjet()));

        self::assertSame([], $manquantes, 'Route projet sans cas de test 404 : l\'ajouter à cas().');
        self::assertSame([], $obsoletes, 'Cas de test sans route : le retirer de cas().');
    }

    /** @return iterable<string, array{string}> */
    public static function routes(): iterable
    {
        foreach (array_keys(self::cas()) as $nom) {
            yield $nom => [$nom];
        }
    }

    #[DataProvider('routes')]
    public function testUnChefDeProjetHorsPerimetreRecoitLaMemeReponseQuUnIdentifiantInexistant(string $nom): void
    {
        $this->connecter('alex-cp');

        $horsPerimetre = $this->appeler($nom, $this->projet, $this->lot);
        $inconnu = $this->appeler($nom, self::INCONNU, self::INCONNU);

        self::assertSame(404, $horsPerimetre['statut']);
        self::assertSame(404, $inconnu['statut']);
        self::assertSame($inconnu['type'], $horsPerimetre['type']);
        self::assertStringNotContainsString('Projet 1', $horsPerimetre['corps']);
    }

    #[DataProvider('routes')]
    public function testLeResponsableEtLeDirecteurLisentLeProjet(string $nom): void
    {
        if ('GET' !== self::cas()[$nom][0]) {
            self::markTestSkipped('Écriture : 404 seulement testé, les cas nominaux ont leurs tests dédiés.');
        }
        // Le formulaire du point hebdomadaire est une saisie du chef de projet : le directeur n'y a pas accès (403, il voit le projet).
        // La préparation du point (US-070) est l'outil du directeur : le chef de projet, même responsable, reçoit 403 (il voit le projet sans pouvoir préparer).
        $profils = match (true) {
            \in_array($nom, ['projet_point_hebdo', '_api_/projets/{id}/points-hebdo/nouveau_get'], true) => ['camille-cp'],
            'projet_preparation_point' === $nom => ['dominique-dp'],
            default => ['camille-cp', 'dominique-dp'],
        };
        foreach ($profils as $profil) {
            $this->connecter($profil);
            self::assertSame(200, $this->appeler($nom, $this->projet, $this->lot)['statut'], $nom . ' / ' . $profil);
        }
    }

    #[DataProvider('routes')]
    public function testLAdministrateurLitLeProjetSansRienEcrire(string $nom): void
    {
        $this->connecter('admin');
        [$methode] = self::cas()[$nom];
        $statut = $this->appeler($nom, $this->projet, $this->lot)['statut'];

        // Les formulaires de saisie du chef de projet (point hebdomadaire) et l'écran de préparation du point du directeur sont refusés à qui voit le projet sans pouvoir agir.
        $attendu = 'GET' === $methode && !\in_array($nom, ['projet_point_hebdo', '_api_/projets/{id}/points-hebdo/nouveau_get', 'projet_preparation_point'], true) ? 200 : 403;
        self::assertSame($attendu, $statut, $nom);
    }

    public function testAucuneEcritureDeLAdministrateur(): void
    {
        $this->connecter('admin');
        foreach (self::cas() as $nom => [$methode]) {
            if ('GET' !== $methode) {
                $this->appeler($nom, $this->projet, $this->lot);
            }
        }

        self::assertSame([0, 0, 0], [$this->base->nombreNotes(), $this->base->nombreArbitrages(), $this->base->nombreRestesAFaire()]);
    }

    public function testAucuneEcritureHorsPerimetre(): void
    {
        $this->connecter('alex-cp');
        foreach (self::cas() as $nom => [$methode]) {
            if ('GET' !== $methode) {
                $this->appeler($nom, $this->projet, $this->lot);
            }
        }

        self::assertSame([0, 0, 0], [$this->base->nombreNotes(), $this->base->nombreArbitrages(), $this->base->nombreRestesAFaire()]);
    }

    /** @return array{statut: int, type: string, corps: string} */
    private function appeler(string $nom, string $projet, string $lot): array
    {
        [$methode, $corps] = self::cas()[$nom];
        $chemin = self::getContainer()->get(RouterInterface::class)->getRouteCollection()->get($nom)?->getPath() ?? '';
        $chemin = str_replace(['{id}', '{projetId}', '{lotId}', '{besoinId}', '{risqueId}', '.{_format}'], [$projet, $projet, $lot, self::INCONNU, self::INCONNU, ''], $chemin);
        $this->client->jsonRequest($methode, $chemin, $corps ?? [], ['HTTP_ACCEPT' => str_contains($chemin, '/api/') ? 'application/ld+json' : 'text/html']);
        $reponse = $this->client->getResponse();

        return ['statut' => $reponse->getStatusCode(), 'type' => (string) $reponse->headers->get('content-type'), 'corps' => (string) $reponse->getContent()];
    }

    private function connecter(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
    }
}
