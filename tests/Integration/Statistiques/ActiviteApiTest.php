<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-019 : GET /api/v1/bu/activite?semaines=4 (CA-1, CA-2, CA-4, CA-5), droit du directeur seul, erreurs RFC 9457.
/**
 * @phpstan-type Semaine array{debut: string, numero: int, ferme: int, provisoire: int, conges: int, sansMission: int, tauxIntercontrat: ?string, niveau: string}
 * @phpstan-type Activite array{id: string, debut: string, fin: string, personnes: int, seuils: array{orange: string, rouge: string}, moyenneIntercontrat: ?string, semaines: list<Semaine>}
 */
final class ActiviteApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testCA1LActiviteDonneParSemaineLesEffectifsLeTauxEtLeNiveau(): void
    {
        $projet = $this->base->creerProjet();
        $personnes = array_map(fn(int $i): string => $this->base->creerCollaborateur('dev'), range(1, 8));
        // Semaine +1 : 5 ferme, 1 provisoire, 1 en congés, 1 sans mission → 1 ÷ 7 = 14,29 % (orange).
        foreach (\array_slice($personnes, 0, 5) as $personne) {
            $this->base->ajouterAffectation($projet, $personne, self::lundi(1), '5');
        }
        $this->base->ajouterAffectation($projet, $personnes[5], self::lundi(1), '2', 'provisoire');
        $this->base->ajouterAbsence($personnes[6], self::lundi(1), '5');
        $this->ouvrirSession('dominique-dp');

        $activite = $this->activite();

        self::assertSame('activite', $activite['id']);
        self::assertSame(self::lundi(1), $activite['debut']);
        self::assertSame(self::lundi(4), $activite['fin']);
        self::assertSame(8, $activite['personnes']);
        self::assertSame(['orange' => '10.00', 'rouge' => '15.00'], $activite['seuils']);
        self::assertCount(4, $activite['semaines']);
        self::assertSame(
            ['debut' => self::lundi(1), 'numero' => (int) (new \DateTimeImmutable(self::lundi(1)))->format('W'), 'ferme' => 5, 'provisoire' => 1, 'conges' => 1, 'sansMission' => 1, 'tauxIntercontrat' => '14.29', 'niveau' => 'orange'],
            $activite['semaines'][0],
        );
        self::assertSame('rouge', $activite['semaines'][1]['niveau'], '8 sans mission sur 8 disponibles la semaine suivante.');
        self::assertSame('100.00', $activite['semaines'][1]['tauxIntercontrat']);
    }

    public function testCA2LaSemaineSousLeSeuilEstNormale(): void
    {
        $projet = $this->base->creerProjet();
        foreach (range(1, 20) as $_) {
            $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev'), self::lundi(1), '5');
        }
        $this->ouvrirSession('dominique-dp');

        $semaine = $this->activite()['semaines'][0];

        self::assertSame('0.00', $semaine['tauxIntercontrat']);
        self::assertSame('normal', $semaine['niveau']);
    }

    public function testCA5UnePersonneNonFacturableNEntrePasDansLeTaux(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev'), self::lundi(1), '5');
        $support = $this->base->creerCollaborateur('support');
        $this->base->ajouterAbsence($support, self::lundi(2), '1');
        self::getContainer()->get(Connection::class)->update('collaborateur', ['facturable' => false], ['id' => $support], ['facturable' => \Doctrine\DBAL\ParameterType::BOOLEAN]);
        $this->ouvrirSession('dominique-dp');

        $activite = $this->activite();

        self::assertSame(1, $activite['personnes']);
        self::assertSame('0.00', $activite['semaines'][0]['tauxIntercontrat']);
    }

    public function testSansPersonneFacturableLesTauxSontAbsentsEtJamaisInventes(): void
    {
        $this->ouvrirSession('dominique-dp');

        $activite = $this->activite();

        self::assertSame(0, $activite['personnes']);
        self::assertNull($activite['moyenneIntercontrat']);
        self::assertSame([null, null, null, null], array_column($activite['semaines'], 'tauxIntercontrat'));
    }

    public function testCA4AucunMotifDAbsenceDansLaReponse(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(1), '5');
        $this->base->ajouterAbsence($julie, self::lundi(2), '5');
        $this->ouvrirSession('dominique-dp');

        $this->activite();

        $corps = mb_strtolower((string) $this->client->getResponse()->getContent());
        foreach (['motif', 'maladie', 'rtt', 'nom', 'collaborateur'] as $interdit) {
            self::assertStringNotContainsString($interdit, $corps);
        }
    }

    public function testLeNombreDeSemainesSeChoisit(): void
    {
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/api/v1/bu/activite?semaines=6', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        /** @var Activite $donnees */
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertCount(6, $donnees['semaines']);
    }

    public function testUnNombreDeSemainesInvalideEstRefuseEnProblemeRfc9457(): void
    {
        $this->ouvrirSession('dominique-dp');

        foreach (['0', '13', 'quatre'] as $valeur) {
            $this->client->request('GET', '/api/v1/bu/activite?semaines=' . $valeur, server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(422, $valeur);
            self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
        }
    }

    public function testLeChefDeProjetEtLAdministrateurSontRefusesEnProblemeRfc9457(): void
    {
        foreach (['camille-cp', 'admin'] as $profil) {
            $this->ouvrirSession($profil);
            $this->client->request('GET', '/api/v1/bu/activite', server: ['HTTP_ACCEPT' => 'application/json']);

            self::assertResponseStatusCodeSame(403, $profil);
            self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
        }
    }

    public function testSansSessionRepond401(): void
    {
        $this->client->request('GET', '/api/v1/bu/activite', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    /** @return Activite */
    private function activite(): array
    {
        $this->client->request('GET', '/api/v1/bu/activite?semaines=4', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var Activite */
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
