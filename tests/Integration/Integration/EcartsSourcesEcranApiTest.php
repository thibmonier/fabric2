<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * US-069 : écran /imports/ecarts et API GET /api/v1/integration/ecarts (CA-1 à CA-5) : mêmes handler et même droit, RFC 9457.
 * Horloge figée au 16/12/2026 (semaine courante du 14/12, fenêtre du 19/10 au 07/12).
 *
 * @phpstan-type Ligne array{personne: string, projet: string, projetId: string, semaine: string, planifie: string, saisi: string, ecart: string}
 * @phpstan-type Ecarts array{tolerance: string, aucunEcart: bool, planifiesSansTemps: list<Ligne>, tempsSansAffectation: list<Ligne>, floatLe: ?string, everwinLe: ?string}
 */
final class EcartsSourcesEcranApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        foreach ([['camille-cp', Role::ChefDeProjet], ['dominique-dp', Role::Directeur], ['admin', Role::Administrateur]] as [$code, $role]) {
            UtilisateurFactory::createOne(['code' => $code, 'nom' => $code, 'role' => $role]);
        }
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->projet = $base->creerProjet();
        $inès = $base->creerCollaborateur('dev');
        $base->ajouterAffectation($this->projet, $inès, '2026-12-07', '3');
        $base->ajouterTempsDe($inès, $this->projet, null, '2026-11-24', '2');
    }

    public function testCA5LeChefDeProjetRecoit404SurLEcranEtSurLApi(): void
    {
        $this->session('camille-cp');

        $this->client->request('GET', '/imports/ecarts');
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/api/v1/integration/ecarts', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
        self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('Content-Type'));
    }

    public function testCA5LeDirecteurEtLAdministrateurLisentLEcranEtLApi(): void
    {
        foreach (['dominique-dp', 'admin'] as $profil) {
            $this->session($profil);
            $this->client->request('GET', '/imports/ecarts');
            self::assertResponseIsSuccessful($profil);
            self::assertSelectorTextContains('h1', 'Écarts entre sources');
            self::assertSame(200, $this->api()['statut'], $profil);
        }
    }

    public function testCA1EtCA2LEcranEtLApiDisentLesMemesDeuxEcarts(): void
    {
        $this->session('admin');
        $api = $this->api()['donnees'];
        $this->client->request('GET', '/imports/ecarts');

        self::assertSame('0.50', $api['tolerance']);
        self::assertCount(1, $api['planifiesSansTemps']);
        self::assertCount(1, $api['tempsSansAffectation']);
        self::assertSame(['3.00', '0.00', '3.00', '2026-12-07'], [$api['planifiesSansTemps'][0]['planifie'], $api['planifiesSansTemps'][0]['saisi'], $api['planifiesSansTemps'][0]['ecart'], $api['planifiesSansTemps'][0]['semaine']]);
        self::assertSame(['0.00', '2.00'], [$api['tempsSansAffectation'][0]['planifie'], $api['tempsSansAffectation'][0]['saisi']]);
        self::assertSelectorCount(1, '[data-ecarts-liste="planifie_sans_temps"] [data-ecart]');
        self::assertSelectorCount(1, '[data-ecarts-liste="temps_sans_affectation"] [data-ecart]');
        self::assertSelectorTextContains('[data-ecarts-liste="planifie_sans_temps"] [data-ecart]', '3 j');
        self::assertSelectorTextContains('[data-ecarts-liste="planifie_sans_temps"] [data-ecart]', 'Écart 3 j');
        self::assertSelectorTextContains('[data-ecarts-liste="temps_sans_affectation"] [data-ecart]', 'Écart 2 j');
        self::assertSelectorTextContains('[data-ecarts-tolerance]', 'Tolérance : 0,5 j');
        self::assertSelectorTextContains('[data-ecarts-liste="planifie_sans_temps"]', 'plus qu’Everwin ne montre');
    }

    public function testCA4SansEcartLEcranDitAucunEcartAvecLesDatesDesSources(): void
    {
        $this->session('admin');

        $this->client->request('GET', '/imports/ecarts?projet=' . $this->projet . '&semaine=2026-11-02');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('[data-ecart]');
        self::assertSelectorTextContains('[data-ecarts-vide]', 'Aucun écart entre les sources');
        self::assertSelectorTextContains('[data-ecarts-vide]', 'Sur les 8 dernières semaines');
        self::assertSelectorTextContains('[data-ecarts-vide]', 'Float : aucun import appliqué');
    }

    public function testLesFiltresSontDansLAdresseEtUnFiltreInconnuDonne422SurLApi(): void
    {
        $this->session('admin');

        $this->client->request('GET', '/api/v1/integration/ecarts?semaine=2026-12-14', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('Content-Type'));

        $this->client->request('GET', '/imports/ecarts?semaine=2026-12-14');
        self::assertResponseIsSuccessful();
        // Un seul gabarit, une seule formulation pour « Filtre ignoré » (dashboards et écarts).
        self::assertSelectorTextContains('[data-filtre-inconnu][role=alert]', 'Filtre ignoré.');
        self::assertSelectorTextContains('[data-filtre-inconnu]', 'Tous les résultats sont affichés.');
        self::assertSelectorExists('[data-filtre-inconnu] a[data-reinitialiser][href="/imports/ecarts"]');
        self::assertSelectorExists('[data-ecart]', 'Le filtre inconnu est ignoré et le dit : l\'écran reste lisible.');
    }

    public function testLEcranNeContientAucunStyleEnLigne(): void
    {
        $this->session('admin');
        $this->client->request('GET', '/imports/ecarts');

        self::assertSelectorNotExists('[style]');
    }

    private function session(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }

    /** @return array{statut: int, donnees: Ecarts} */
    private function api(): array
    {
        $this->client->request('GET', '/api/v1/integration/ecarts', server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var Ecarts $donnees */
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true) ?? [];

        return ['statut' => $this->client->getResponse()->getStatusCode(), 'donnees' => $donnees];
    }
}
