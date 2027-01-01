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

/**
 * @phpstan-type Cellule array{debut: string, statut: string, taux: ?string}
 * @phpstan-type Staffing array{id: string, horizon: string, profil: ?string, client: ?string, type: ?string, debut: string, fin: string, profils: list<string>, staffingConnu: bool, seuils: array{sousCharge: string, surcharge: string}, intercontrat: array{moyenne: ?string, niveau: ?string}, besoinsNonCouverts: array{declare: bool, jours: string, projets: int}, semaines: list<array{debut: string, numero: int, capacite: string, ferme: string, provisoire: string, ecart: string, ecartPersonnes: int}>, personnesATraiter: list<array{id: string, nom: string, profil: ?string, semaines: list<Cellule>}>, profilsResume: list<array{profil: string, effectif: int, joursLibres: string, besoin: string, ecart: string}>}
 */
// US-046 : GET /api/v1/bu/staffing?profil=&horizon= (CA-1, CA-2, CA-3, CA-4, CA-5), directeur et administrateur, erreurs RFC 9457.
final class RessourcesApiTest extends WebTestCase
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

    public function testCA1LaChargeLaCapaciteEtLesTuilesParSemaine(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $paul = $this->base->creerCollaborateur('qa');
        $this->base->ajouterAffectation($projet, $julie, self::lundi(1), '5');
        $this->base->ajouterAffectation($projet, $paul, self::lundi(1), '2', 'provisoire');
        $this->base->ajouterAbsence($paul, self::lundi(2), '5');
        $this->ouvrirSession('dominique-dp');

        $donnees = $this->staffing();

        self::assertSame('staffing', $donnees['id']);
        self::assertSame('12s', $donnees['horizon']);
        self::assertSame(self::lundi(1), $donnees['debut']);
        self::assertSame(self::lundi(12), $donnees['fin']);
        self::assertCount(12, $donnees['semaines']);
        self::assertSame(['capacite' => '10.00', 'ferme' => '5.00', 'provisoire' => '2.00', 'ecart' => '3.00'], array_intersect_key($donnees['semaines'][0], array_flip(['capacite', 'ferme', 'provisoire', 'ecart'])));
        self::assertSame('5.00', $donnees['semaines'][1]['capacite'], 'Les congés de Paul sont déduits de la capacité.');
        self::assertSame(['sousCharge' => '80.00', 'surcharge' => '100.00'], $donnees['seuils']);
        self::assertFalse($donnees['besoinsNonCouverts']['declare']);
        self::assertTrue($donnees['staffingConnu']);
        self::assertSame(['dev_back', 'qa'], $donnees['profils']);
    }

    public function testCA2LesPersonnesATraiterPortentLeTauxParSemaineSansMotifDAbsence(): void
    {
        $projet = $this->base->creerProjet();
        $sur = $this->base->creerCollaborateur('devops');
        $libre = $this->base->creerCollaborateur('qa');
        foreach (range(1, 6) as $semaine) {
            $this->base->ajouterAffectation($projet, $sur, self::lundi($semaine), '6.25');
        }
        $this->base->ajouterAbsence($libre, self::lundi(2), '5');
        $this->ouvrirSession('dominique-dp');

        $personnes = $this->staffing()['personnesATraiter'];

        self::assertCount(2, $personnes);
        self::assertSame('qa', $personnes[0]['profil'], 'Les libres passent avant les surchargés.');
        self::assertSame(['libre', 'conges'], \array_slice(array_column($personnes[0]['semaines'], 'statut'), 0, 2));
        self::assertNull($personnes[0]['semaines'][1]['taux'], 'Un congé n\'a pas de taux.');
        self::assertSame(['surcharge', '125.00'], [$personnes[1]['semaines'][0]['statut'], $personnes[1]['semaines'][0]['taux']]);
        $corps = mb_strtolower((string) $this->client->getResponse()->getContent());
        foreach (['motif', 'maladie', 'rtt'] as $interdit) {
            self::assertStringNotContainsString($interdit, $corps);
        }
    }

    public function testCA3LHorizonEtLeProfilFiltrentLaReponse(): void
    {
        $this->base->creerCollaborateur('dev_back');
        $this->base->creerCollaborateur('qa');
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/api/v1/bu/staffing?horizon=4s&profil=qa', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        $donnees = $this->decoder();
        self::assertCount(4, $donnees['semaines']);
        self::assertSame('qa', $donnees['profil']);
        self::assertSame('5.00', $donnees['semaines'][0]['capacite']);
        self::assertSame(['dev_back', 'qa'], $donnees['profils']);
    }

    // US-058 CA-3, CA-6 : le client et le type filtrent l'API comme l'écran, et la réponse nomme le filtre.
    public function testUS058LeClientEtLeTypeFiltrentLaChargeEtSontRappelesDansLaReponse(): void
    {
        $forfait = $this->base->creerProjet();
        $regie = $this->base->creerProjet(type: 'regie');
        $julie = $this->base->creerCollaborateur('dev_back');
        $lundi = self::lundi(1);
        $this->base->ajouterAffectation($forfait, $julie, $lundi, '3');
        $this->base->ajouterAffectation($regie, $julie, $lundi, '2');
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/api/v1/bu/staffing?horizon=4s&type=regie', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        $donnees = $this->decoder();
        self::assertSame('regie', $donnees['type']);
        self::assertSame('2.00', $donnees['semaines'][0]['ferme']);
    }

    public function testLesBesoinsNonCouvertsViennentDesBesoinsDeclares(): void
    {
        $projet = $this->base->creerProjet();
        $julie = $this->base->creerCollaborateur('dev_back');
        $this->base->ajouterBesoin($projet, 'dev_back', '4', self::lundi(1), self::lundi(2));
        $this->base->ajouterAffectation($projet, $julie, self::lundi(1), '1');
        $this->ouvrirSession('dominique-dp');

        $donnees = $this->staffing();

        self::assertSame(['declare' => true, 'jours' => '7.00', 'projets' => 1], $donnees['besoinsNonCouverts']);
        self::assertSame(['profil' => 'dev_back', 'effectif' => 1, 'joursLibres' => '19.00', 'besoin' => '7.00', 'ecart' => '12.00'], $donnees['profilsResume'][0]);
    }

    public function testCA5SansAffectationLesChiffresSontAbsentsEtJamaisInventes(): void
    {
        $this->base->creerCollaborateur('dev_back');
        $this->ouvrirSession('dominique-dp');

        $donnees = $this->staffing();

        self::assertFalse($donnees['staffingConnu']);
        self::assertNull($donnees['intercontrat']['moyenne']);
        self::assertFalse($donnees['besoinsNonCouverts']['declare']);
    }

    public function testCA4LeChefDeProjetEstRefuseEnProblemeRfc9457(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/bu/staffing', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
    }

    public function testLAdministrateurEstAccepte(): void
    {
        $this->ouvrirSession('admin');

        $this->client->request('GET', '/api/v1/bu/staffing', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
    }

    public function testUnHorizonOuUnProfilInconnusSontRefusesEn422(): void
    {
        $this->ouvrirSession('dominique-dp');

        foreach (['horizon=7s', 'horizon=', 'profil=inconnu', 'type=tma', 'client=pas-un-identifiant'] as $requete) {
            $this->client->request('GET', '/api/v1/bu/staffing?' . $requete, server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(422, $requete);
            self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
        }
    }

    public function testSansSessionRepond401(): void
    {
        $this->client->request('GET', '/api/v1/bu/staffing', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    /** @return Staffing */
    private function staffing(): array
    {
        $this->client->request('GET', '/api/v1/bu/staffing', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();

        return $this->decoder();
    }

    /** @return Staffing */
    private function decoder(): array
    {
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
