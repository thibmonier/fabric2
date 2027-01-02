<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// Revue des maquettes : un seul service de composition de l'accueil par profil ; l'écran et GET /api/v1/accueil disent la même chose.
final class AccueilPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private Connection $connexion;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLeChefDeProjetVoitSesPointsARemplirEtSesActionsEcheesALEcranEtDansLApi(): void
    {
        $a = $this->base->creerProjet('camille-cp', '100000', '100');
        $b = $this->base->creerProjet('camille-cp', '100000', '100');
        $this->action($a, 'Valider le périmètre de recette', '-2 days');

        $api = $this->api('camille-cp');
        $this->client->request('GET', '/accueil');

        $ecran = $this->client->getCrawler()->filter('[data-a-faire-point]')->each(static fn($n): string => (string) $n->attr('data-a-faire-point'));
        sort($ecran);
        $attendus = [$a, $b];
        sort($attendus);
        $ids = array_map(static fn(mixed $v): string => \is_string($v) ? $v : '', array_column($this->liste($api, 'pointsARemplir'), 'id'));
        sort($ids);
        self::assertSame($attendus, $ids);
        self::assertSame($attendus, $ecran);
        self::assertSame(['Valider le périmètre de recette'], array_map(static fn(mixed $v): string => \is_string($v) ? $v : '', array_column($this->liste($api, 'actionsEchues'), 'contenu')));
        self::assertSelectorTextContains('[data-a-faire-action]', 'Valider le périmètre de recette');
        self::assertSelectorNotExists('[data-a-faire] .etat-vide');
    }

    // US-066 (TASK-499) : l'action échue vient d'une note ; « Ouvrir » mène au fil de notes, ancré sur cette note, et le dit (pas à la fiche, dont la carte des risques est vide).
    public function testUneActionEcheeOuvreLaNoteDOrigineEtLeDit(): void
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', '100');
        $note = $this->action($projet, 'Valider le périmètre de recette', '-2 days');

        $api = $this->api('camille-cp');
        $this->client->request('GET', '/accueil');

        $action = $this->liste($api, 'actionsEchues')[0];
        self::assertSame($note, $action['id']);
        self::assertSame(HorlogeFigee::relatif('-20 days')->format('Y-m-d'), $action['creeLe']);
        self::assertSelectorExists(\sprintf('[data-a-faire-action] a[href="/projets/%s/notes#note-%s"]', $projet, $note));
        self::assertSelectorTextContains('[data-a-faire-action]', 'Action issue d\'une note du ' . HorlogeFigee::relatif('-20 days')->format('d/m'));
        self::assertSelectorNotExists(\sprintf('[data-a-faire-action] a[href="/projets/%s"]', $projet));
    }

    public function testSansRienAFaireLaCarteLeDitSansPromettreUnProchainSprint(): void
    {
        $this->api('camille-cp');
        $this->client->request('GET', '/accueil');

        self::assertSelectorTextContains('[data-a-faire] .etat-vide', 'Rien à faire cette semaine');
        self::assertSelectorTextNotContains('[data-a-faire]', 'sprint');
    }

    public function testLeDirecteurNaPasDeCarteAFaireEtLApiLeDitParUnBlocNul(): void
    {
        $this->base->creerProjet('camille-cp', '100000', '100');
        $api = $this->api('dominique-dp');
        $this->client->request('GET', '/accueil');

        self::assertNull($api['aFaire']);
        self::assertSelectorNotExists('[data-a-faire]');
    }

    public function testLAdministrateurNAPasDAccueilDeProjetsEtLApiRefuse(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'admin']);
        $this->client->request('GET', '/api/v1/accueil', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/accueil');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[data-accueil=ADMIN]');
    }

    /** @return array<string, mixed> */
    private function api(string $profil): array
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/api/v1/accueil', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        /** @var array<string, mixed> $donnees */

        return $donnees;
    }

    private function action(string $projet, string $contenu, string $echeance): string
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('note', [
            'id' => $id, 'projet_id' => $projet, 'type' => 'action', 'contenu' => $contenu, 'auteur' => 'camille-cp',
            'cree_le' => (HorlogeFigee::relatif('-20 days'))->format('Y-m-d\TH:i:sP'), 'responsable' => 'camille-cp',
            'echeance' => HorlogeFigee::relatif($echeance)->format('Y-m-d'),
        ]);

        return $id;
    }

    /**
     * @param array<string, mixed> $api
     *
     * @return list<array<string, mixed>>
     */
    private function liste(array $api, string $cle): array
    {
        $aFaire = $api['aFaire'];
        self::assertIsArray($aFaire);
        $liste = $aFaire[$cle];
        self::assertIsArray($liste);

        /** @var list<array<string, mixed>> $liste */
        return $liste;
    }
}
