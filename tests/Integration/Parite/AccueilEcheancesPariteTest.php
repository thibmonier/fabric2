<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Domain\ControleAlertes;
use App\Projet\Domain\ControlesAlertesRepository;
use App\Projet\Domain\ResultatControle;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-055 CA-1 à CA-5 : GET /api/v1/accueil expose les prochaines échéances du périmètre et le dernier contrôle des alertes (horloge figée au 16/12/2026 à 10:00).
final class AccueilEcheancesPariteTest extends WebTestCase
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
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLeChefDeProjetVoitTroisEcheancesTrieesAvecLeurProjet(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $this->base->creerJalon($projet, HorlogeFigee::jour('+5 days'), 'Recette usager');
        $this->base->ajouterEcheance($projet, 'Facture de la recette', HorlogeFigee::jour('+12 days'), '14400.00');
        $this->action($projet, 'Valider le périmètre', '+9 days');
        $this->pointFait($projet);

        $echeances = $this->api('camille-cp')['prochainesEcheances'];

        self::assertIsArray($echeances);
        self::assertSame(
            [['jalon', HorlogeFigee::jour('+5 days'), 'Projet 1', 'Recette usager'], ['action', HorlogeFigee::jour('+9 days'), 'Projet 1', 'Valider le périmètre'], ['facturation', HorlogeFigee::jour('+12 days'), 'Projet 1', 'Facture de la recette']],
            array_map(static fn(mixed $e): array => \is_array($e) ? [$e['type'], $e['date'], $e['projetNom'], $e['libelle']] : [], $echeances),
        );
        self::assertIsArray($echeances[0]);
        self::assertSame($projet, $echeances[0]['projetId']);
    }

    public function testLesEcheancesDUnAutreChefDeProjetNeSontPasExposees(): void
    {
        $autre = $this->base->creerProjet('alex-cp');
        $this->base->creerJalon($autre, HorlogeFigee::jour('+5 days'), 'Jalon d\'Alex');
        $this->pointFait($autre);

        self::assertSame([], $this->api('camille-cp')['prochainesEcheances']);
    }

    public function testAuPlusCinqEcheancesEtJamaisAuDelaDeTrenteJours(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        foreach (range(1, 7) as $i) {
            $this->base->creerJalon($projet, HorlogeFigee::jour('+' . $i . ' days'), 'Jalon ' . $i);
        }
        $this->base->creerJalon($projet, HorlogeFigee::jour('+31 days'), 'Trop loin');
        $this->pointFait($projet);

        $echeances = $this->api('camille-cp')['prochainesEcheances'];

        self::assertIsArray($echeances);
        self::assertCount(5, $echeances);
    }

    public function testSansEcheanceLaListeEstVide(): void
    {
        self::assertSame([], $this->api('camille-cp')['prochainesEcheances']);
    }

    public function testLeDirecteurVoitJalonsEtFacturationsDuPortefeuilleSansActions(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $autre = $this->base->creerProjet('alex-cp');
        $this->base->creerJalon($autre, HorlogeFigee::jour('+3 days'), 'Jalon d\'Alex');
        $this->base->ajouterEcheance($projet, 'Facture', HorlogeFigee::jour('+8 days'), '5000.00');
        $this->action($projet, 'Action de Camille', '+4 days');

        $echeances = $this->api('dominique-dp')['prochainesEcheances'];

        self::assertIsArray($echeances);
        self::assertSame(['jalon', 'facturation'], array_map(static fn(mixed $e): mixed => \is_array($e) ? $e['type'] : null, $echeances));
    }

    public function testLeChefDeProjetNeRecoitQueLHorodatageDuDernierControleLeDirecteurLeDetail(): void
    {
        $depot = self::getContainer()->get(ControlesAlertesRepository::class);
        $fin = new \DateTimeImmutable('2026-12-16T06:00:00+01:00');
        $depot->enregistrer(new ControleAlertes($depot->identifiantSuivant(), $fin->modify('-3 seconds'), $fin, 12, 0, ResultatControle::Reussi));

        $cp = $this->api('camille-cp')['dernierControle'];
        $dp = $this->api('dominique-dp')['dernierControle'];

        self::assertSame(['termineLe' => '2026-12-16T06:00:00+01:00'], $cp);
        self::assertIsArray($dp);
        self::assertSame(['2026-12-16T06:00:00+01:00', 12, 0], [$dp['termineLe'], $dp['projetsEvalues'], $dp['echecs']]);
    }

    public function testSansControleEnregistreLeDernierControleEstNulJamaisUneDateInventee(): void
    {
        self::assertNull($this->api('camille-cp')['dernierControle']);
        self::assertNull($this->api('dominique-dp')['dernierControle']);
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

    private function action(string $projet, string $contenu, string $echeance): void
    {
        $this->connexion->insert('note', [
            'id' => Uuid::v7()->toRfc4122(), 'projet_id' => $projet, 'type' => 'action', 'contenu' => $contenu, 'auteur' => 'camille-cp',
            'cree_le' => (HorlogeFigee::relatif('-20 days'))->format('Y-m-d\TH:i:sP'), 'responsable' => 'camille-cp',
            'echeance' => HorlogeFigee::relatif($echeance)->format('Y-m-d'),
        ]);
    }

    /** Le point de la semaine est fait : l'échéance « point hebdomadaire » n'entre pas dans le cas testé. */
    private function pointFait(string $projet): void
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', ['id' => $id, 'projet_id' => $projet, 'semaine' => HorlogeFigee::lundi()->format('Y-m-d'), 'statut_global' => 'vert', 'statut_affiche' => 'vert', 'saisi_par' => 'camille-cp', 'saisi_le' => HorlogeFigee::instant()->format('Y-m-d\TH:i:sP')]);
        foreach (['delais', 'perimetre_qualite', 'budget', 'relation_client'] as $axe) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable']);
        }
    }
}
