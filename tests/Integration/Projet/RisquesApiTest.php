<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-060 : GET et POST /api/v1/projets/{id}/risques, POST .../risques/{id}/cloture (CA-1 à CA-6) et risquesEchus du point à ouvrir, sur PostgreSQL réel.
final class RisquesApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLeChefDeProjetDeclareUnRisqueQuiApparaitDansLaListe(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->declarer($projet, $this->corps());

        self::assertResponseStatusCodeSame(201);
        $risque = $this->reponse();
        self::assertSame(['Prestataire unique', 'elevee', 'Trouver un second prestataire', 'Camille', '2027-01-29', 'ouvert', 'camille-cp'], [$risque['libelle'], $risque['gravite'], $risque['action'], $risque['responsable'], $risque['echeance'], $risque['statut'], $risque['creePar']]);
        self::assertSame(1, $this->nombre());
        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/risques');
        self::assertResponseIsSuccessful();
        self::assertSame(['Prestataire unique'], array_column($this->liste(), 'libelle'));
    }

    public function testLeQuatriemeRisqueOuvertRepond422AvecLeMessageDuPlafond(): void
    {
        $projet = $this->base->creerProjet();
        foreach (['Un', 'Deux', 'Trois'] as $libelle) {
            $this->base->ajouterRisque($projet, $libelle, '2027-01-29');
        }
        $this->ouvrirSession('camille-cp');

        $this->declarer($projet, $this->corps());

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertStringContainsString('Trois risques majeurs au plus : clos ou modifie l\'un d\'eux', $this->detail());
        self::assertSame(3, $this->nombre());
    }

    public function testUnRisqueCloLibereUnePlace(): void
    {
        $projet = $this->base->creerProjet();
        $clos = $this->base->ajouterRisque($projet, 'Un', '2027-01-29');
        $this->base->ajouterRisque($projet, 'Deux', '2027-01-29');
        $this->base->ajouterRisque($projet, 'Trois', '2027-01-29');
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/risques/' . $clos . '/cloture');
        self::assertResponseStatusCodeSame(204);
        $this->declarer($projet, $this->corps());

        self::assertResponseStatusCodeSame(201);
        self::assertSame('clos', $this->connexion->fetchOne('SELECT statut FROM risque WHERE id = :id', ['id' => $clos]));
        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/risques');
        self::assertCount(3, $this->liste());
    }

    /** @return iterable<string, array{array<string, mixed>, list<string>}> */
    public static function saisiesInvalides(): iterable
    {
        yield 'vide' => [[], ['libelle', 'gravite', 'action', 'responsable', 'echeance']];
        yield 'gravité inconnue' => [['gravite' => 'critique'], ['gravite']];
        yield 'échéance absurde' => [['echeance' => '2027-02-31'], ['echeance']];
        yield 'responsable vide' => [['responsable' => ' '], ['responsable']];
    }

    /**
     * @param array<string, mixed> $corps
     * @param list<string>         $champs
     */
    #[DataProvider('saisiesInvalides')]
    public function testUneSaisieInvalideRepond422AvecUnMessageParChampEtNEcritRien(array $corps, array $champs): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->declarer($projet, [] === $corps ? [] : $corps + $this->corps());

        self::assertResponseStatusCodeSame(422);
        $detail = $this->detail();
        foreach ($champs as $champ) {
            self::assertStringContainsString('« ' . $champ . ' »', $detail);
        }
        self::assertSame(0, $this->nombre());
    }

    public function testUnCorpsQuiNEstPasDuJsonRepond415EtNEcritRien(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->client->request('POST', '/api/v1/projets/' . $projet . '/risques', $this->corps(), [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded']);

        self::assertResponseStatusCodeSame(415);
        self::assertSame(0, $this->nombre());
    }

    public function testLeProjetHorsPerimetreEstIntrouvableLeDirecteurVoitMaisNeGerePas(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $risque = $this->base->ajouterRisque($projet, 'Un', '2027-01-29');

        foreach (['alex-cp' => 404, 'admin' => 404, 'dominique-dp' => 403] as $profil => $statut) {
            $this->ouvrirSession($profil);
            $this->declarer($projet, $this->corps());
            self::assertResponseStatusCodeSame($statut);
            $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/risques/' . $risque . '/cloture');
            self::assertResponseStatusCodeSame($statut);
        }
        self::assertSame(1, $this->nombre());
        self::assertSame('ouvert', $this->connexion->fetchOne('SELECT statut FROM risque WHERE id = :id', ['id' => $risque]));
    }

    public function testLeDirecteurLitLesRisquesMaisPasLeChefDUnAutreProjet(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $this->base->ajouterRisque($projet, 'Un', '2027-01-29');

        $this->ouvrirSession('dominique-dp');
        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/risques');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->liste());

        $this->ouvrirSession('alex-cp');
        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/risques');
        self::assertResponseStatusCodeSame(404);
    }

    public function testUnProjetInconnuRepond404EtSansSessionRepond401(): void
    {
        $this->client->jsonRequest('GET', '/api/v1/projets/0194f1c2-0009-7000-8000-000000000009/risques');
        self::assertResponseStatusCodeSame(401);

        $this->ouvrirSession('camille-cp');
        $this->declarer('0194f1c2-0009-7000-8000-000000000009', $this->corps());
        self::assertResponseStatusCodeSame(404);
    }

    public function testCloreLeRisqueDUnAutreProjetRepond404SansRienChanger(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $autre = $this->base->creerProjet('camille-cp');
        $risque = $this->base->ajouterRisque($projet, 'Un', '2027-01-29');
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('POST', '/api/v1/projets/' . $autre . '/risques/' . $risque . '/cloture');

        self::assertResponseStatusCodeSame(404);
        self::assertSame('ouvert', $this->connexion->fetchOne('SELECT statut FROM risque WHERE id = :id', ['id' => $risque]));
    }

    public function testLaListeDitLesJoursDeRetardDeLActionEchue(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterRisque($projet, 'Échu', HorlogeFigee::relatif('today -3 days')->format('Y-m-d'));
        $this->base->ajouterRisque($projet, 'À venir', HorlogeFigee::relatif('today +10 days')->format('Y-m-d'));
        $this->base->ajouterRisque($projet, 'Clos', HorlogeFigee::relatif('today -9 days')->format('Y-m-d'), 'clos');
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/risques');

        $liste = $this->liste();
        self::assertSame(['Échu', 'À venir'], array_column($liste, 'libelle'));
        self::assertSame([true, false], array_column($liste, 'actionEchue'));
        // La sérialisation omet une valeur nulle : absent = action pas échue, jamais zéro.
        self::assertSame([3, null], array_map(static fn(array $r): mixed => $r['joursDeRetard'] ?? null, $liste));
    }

    // CA-4 et CA-5 : le point à ouvrir expose les actions échues, les plus anciennes d'abord ; un risque clos n'y figure plus.
    public function testLePointAOuvrirExposeLesRisquesEchusEtPlusLesClos(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterRisque($projet, 'Récent', HorlogeFigee::relatif('today -2 days')->format('Y-m-d'));
        $ancien = $this->base->ajouterRisque($projet, 'Ancien', HorlogeFigee::relatif('today -8 days')->format('Y-m-d'));
        $this->base->ajouterRisque($projet, 'À venir', HorlogeFigee::relatif('today +5 days')->format('Y-m-d'));
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/points-hebdo/nouveau');
        $echus = $this->reponse()['risquesEchus'];

        self::assertIsArray($echus);
        self::assertSame(['Ancien', 'Récent'], array_column($echus, 'libelle'));
        self::assertSame([8, 2], array_column($echus, 'joursDeRetard'));

        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/risques/' . $ancien . '/cloture');
        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/points-hebdo/nouveau');
        $echus = $this->reponse()['risquesEchus'];
        self::assertIsArray($echus);
        self::assertSame(['Récent'], array_column($echus, 'libelle'));
    }

    public function testSansRisqueEchuLePointExposeUneListeVide(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/points-hebdo/nouveau');

        self::assertSame([], $this->reponse()['risquesEchus']);
    }

    /** @return array<string, string> */
    private function corps(): array
    {
        return ['libelle' => 'Prestataire unique', 'gravite' => 'elevee', 'action' => 'Trouver un second prestataire', 'responsable' => 'Camille', 'echeance' => '2027-01-29'];
    }

    /** @param array<string, mixed> $corps */
    private function declarer(string $projet, array $corps): void
    {
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/risques', $corps);
    }

    /** @return array<string, mixed> */
    private function reponse(): array
    {
        $corps = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($corps);

        /** @var array<string, mixed> $corps */
        return $corps;
    }

    private function detail(): string
    {
        $detail = $this->reponse()['detail'] ?? null;
        self::assertIsString($detail);

        return $detail;
    }

    /** @return list<array<string, mixed>> */
    private function liste(): array
    {
        $liste = $this->reponse();
        $liste = $liste['member'] ?? $liste['hydra:member'] ?? $liste;
        self::assertIsArray($liste);

        /** @var list<array<string, mixed>> $liste */
        return $liste;
    }

    private function nombre(): int
    {
        $nombre = $this->connexion->fetchOne('SELECT COUNT(*) FROM risque');
        self::assertIsInt($nombre);

        return $nombre;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
