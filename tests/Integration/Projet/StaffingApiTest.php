<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-010 : GET /api/v1/projets/{id}/staffing?semaines=8 (CA-1 à CA-3, CA-5, droits ProjetVoter, erreurs RFC 9457).
/**
 * @phpstan-type Cellule array{ferme: string, provisoire: string, absence: string}
 * @phpstan-type Staffing array{id: string, debut: string, fin: string, semaines: list<array{debut: string, numero: int, ferme: string, provisoire: string, aucuneAffectation: bool}>, personnes: list<array{nom: string, profil: ?string, semaines: list<Cellule>, totalAffecte: string}>, profils: list<array{profil: string, semaines: list<Cellule>, total: string}>}
 */
final class StaffingApiTest extends WebTestCase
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

    public function testLeStaffingDonneParSemaineLesJoursParPersonneEtParProfil(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $paul = $this->base->creerCollaborateur('qa');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '5');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(1), '2.5', 'provisoire');
        $this->base->ajouterAffectation($projet, $paul, self::lundi(1), '3');
        $this->base->ajouterAbsence($julie, self::lundi(2), '5');
        $this->ouvrirSession('camille-cp');

        $staffing = $this->staffing($projet);

        self::assertSame($projet, $staffing['id']);
        self::assertSame(self::lundi(0), $staffing['debut']);
        self::assertSame(self::lundi(7), $staffing['fin']);
        self::assertCount(8, $staffing['semaines']);
        self::assertSame('5.00', $staffing['semaines'][0]['ferme']);
        self::assertSame('3.00', $staffing['semaines'][1]['ferme']);
        self::assertSame('2.50', $staffing['semaines'][1]['provisoire']);
        self::assertTrue($staffing['semaines'][2]['aucuneAffectation']);
        self::assertFalse($staffing['semaines'][0]['aucuneAffectation']);
        self::assertCount(2, $staffing['personnes']);
        $premiere = $staffing['personnes'][0];
        self::assertSame('dev_back', $premiere['profil']);
        self::assertSame('7.50', $premiere['totalAffecte']);
        self::assertSame(['ferme' => '5.00', 'provisoire' => '0.00', 'absence' => '0.00'], $premiere['semaines'][0]);
        self::assertSame('5.00', $premiere['semaines'][2]['absence']);
        self::assertSame(['dev_back', 'qa'], array_column($staffing['profils'], 'profil'));
    }

    public function testUneAbsenceNeDonneQueDesJoursAucunMotif(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(0), '5');
        $this->base->ajouterAbsence($julie, self::lundi(1), '5');
        $this->ouvrirSession('camille-cp');

        $this->staffing($projet);

        $corps = (string) $this->client->getResponse()->getContent();
        foreach (['motif', 'maladie', 'conge', 'congé'] as $interdit) {
            self::assertStringNotContainsString($interdit, $corps);
        }
    }

    public function testLeNombreDeSemainesSeChoisit(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing?semaines=4', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        /** @var Staffing $donnees */
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertCount(4, $donnees['semaines']);
    }

    public function testUnNombreDeSemainesInvalideEstRefuseEnProblemeRfc9457(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        foreach (['0', '13', 'huit'] as $valeur) {
            $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing?semaines=' . $valeur, server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(422, $valeur);
            self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
        }
    }

    public function testLeChefDeProjetDUnAutreProjetEstRefuse(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
    }

    public function testLeDirecteurVoitLeStaffingDeTousLesProjets(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrirSession('dominique-dp');

        self::assertSame($projet, $this->staffing($projet)['id']);
    }

    public function testSansSessionRepond401EtUnProjetInconnuRepond404(): void
    {
        $projet = $this->base->creerProjet();
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(401);

        $this->ouvrirSession('dominique-dp');
        $this->client->request('GET', '/api/v1/projets/0194f1c2-0000-7000-8000-000000000000/staffing', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
    }

    /** @return Staffing */
    private function staffing(string $projet): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing?semaines=8', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var Staffing */
        return $donnees;
    }

    /** Le lundi de la semaine courante, plus `$decalage` semaines. */
    private static function lundi(int $decalage): string
    {
        return (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
