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

// US-015 : POST /api/v1/projets/{id}/arbitrages et POST /api/v1/arbitrages/{id}/reponse (CA-1 à CA-5) sur PostgreSQL réel.
final class ArbitragesApiTest extends WebTestCase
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
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testUneDemandeCompleteEstEnregistreeOuverte(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->demander($projet, $this->corpsComplet());

        self::assertResponseStatusCodeSame(201);
        $arbitrage = $this->corps();
        self::assertSame(['ouverte', 'Réduire ou prolonger ?', ['Réduire', 'Prolonger'], '2027-02-05', 'camille-cp', false], [$arbitrage['statut'], $arbitrage['cause'], $arbitrage['options'], $arbitrage['echeance'], $arbitrage['demandePar'], $arbitrage['enRetard']]);
        self::assertSame(1, $this->nombre());
    }

    /** @return iterable<string, array{array<string, mixed>, list<string>}> */
    public static function demandesIncompletes(): iterable
    {
        yield 'sans cause' => [['cause' => '', 'options' => ['A', 'B'], 'echeance' => '2027-02-05'], ['cause']];
        yield 'sans options' => [['cause' => 'Quoi ?', 'echeance' => '2027-02-05'], ['options']];
        yield 'une option' => [['cause' => 'Quoi ?', 'options' => ['A'], 'echeance' => '2027-02-05'], ['options']];
        yield 'sans échéance' => [['cause' => 'Quoi ?', 'options' => ['A', 'B']], ['echeance']];
        yield 'rien' => [[], ['cause', 'options', 'echeance']];
    }

    /**
     * @param array<string, mixed> $corps
     * @param list<string>         $champs
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('demandesIncompletes')]
    public function testUneDemandeIncompleteRepond422AvecUnMessageParChampManquant(array $corps, array $champs): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->demander($projet, $corps);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        foreach ($champs as $champ) {
            self::assertStringContainsString('« ' . $champ . ' »', self::texte($this->corps()['detail']));
        }
        self::assertSame(0, $this->nombre());
    }

    public function testLeChefDeProjetEstRefuseSurLeProjetDUnAutre(): void
    {
        $projet = $this->base->creerProjet('alex-cp');
        $this->ouvrirSession('camille-cp');

        $this->demander($projet, $this->corpsComplet());

        self::assertResponseStatusCodeSame(404);
        self::assertSame(0, $this->nombre());
    }

    public function testLeDirecteurEtLAdministrateurNeDemandentPas(): void
    {
        $projet = $this->base->creerProjet();
        foreach (['dominique-dp', 'admin'] as $profil) {
            $this->ouvrirSession($profil);
            $this->demander($projet, $this->corpsComplet());
            // Le directeur voit le projet sans pouvoir demander (403) ; l'administrateur n'est pas dans le périmètre (404, US-065).
            self::assertResponseStatusCodeSame('admin' === $profil ? 404 : 403);
        }
    }

    public function testLeDirecteurTrancheEtLaDemandeDevientTrancheeAvecReponseAuteurEtDate(): void
    {
        $id = $this->demandeOuverte();
        $this->ouvrirSession('dominique-dp');

        $this->repondre($id, ['option' => 2, 'commentaire' => 'Après la recette']);

        self::assertResponseIsSuccessful();
        $arbitrage = $this->corps();
        self::assertSame(['tranchee', 2, 'Après la recette', 'dominique-dp'], [$arbitrage['statut'], $arbitrage['optionRetenue'], $arbitrage['reponse'], $arbitrage['reponduPar']]);
        self::assertEqualsWithDelta(HorlogeFigee::instant()->getTimestamp(), (new \DateTimeImmutable(self::texte($arbitrage['reponduLe'])))->getTimestamp(), 30);
    }

    public function testUneReponseDuChefDeProjetRepond403(): void
    {
        $id = $this->demandeOuverte();

        $this->repondre($id, ['option' => 1]);

        self::assertResponseStatusCodeSame(403);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertSame('ouverte', $this->connexion->fetchOne('SELECT statut FROM arbitrage'));
    }

    public function testUneReponseDUnChefDeProjetHorsPerimetreRepond404SansRevelerLaDemande(): void
    {
        UtilisateurFactory::createOne(['code' => 'alex-cp', 'nom' => 'Alex', 'role' => Role::ChefDeProjet]);
        $id = $this->demandeOuverte();
        $this->ouvrirSession('alex-cp');

        $this->repondre($id, ['option' => 1]);

        self::assertResponseStatusCodeSame(404);
        self::assertSame('ouverte', $this->connexion->fetchOne('SELECT statut FROM arbitrage'));
    }

    public function testUneOptionHorsDemandeOuUneDemandeDejaTrancheeSontRefusees(): void
    {
        $id = $this->demandeOuverte();
        $this->ouvrirSession('dominique-dp');

        $this->repondre($id, ['option' => 5]);
        self::assertResponseStatusCodeSame(422);

        $this->repondre($id, ['option' => 'A']);
        self::assertResponseStatusCodeSame(422);

        $this->repondre($id, ['option' => 1]);
        self::assertResponseIsSuccessful();
        $this->repondre($id, ['option' => 2]);
        self::assertResponseStatusCodeSame(409);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testUneDemandeInconnueRepond404(): void
    {
        $this->ouvrirSession('dominique-dp');

        $this->repondre('018f0000-0000-7000-8000-000000000000', ['option' => 1]);

        self::assertResponseStatusCodeSame(404);
    }

    public function testLeChefDeProjetRetireSaDemandeTantQueLeDirecteurNAPasTranche(): void
    {
        $id = $this->demandeOuverte();

        $this->client->jsonRequest('POST', '/api/v1/arbitrages/' . $id . '/retrait', [], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        self::assertSame('retiree', $this->corps()['statut']);
    }

    public function testUneDemandeRetireeNeSeVoitPlusEtLeDirecteurNePeutPasRetirer(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');
        $this->demander($projet, $this->corpsComplet());
        $id = self::texte($this->corps()['id']);
        $this->ouvrirSession('dominique-dp');

        $this->client->jsonRequest('POST', '/api/v1/arbitrages/' . $id . '/retrait', [], ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(404);
    }

    public function testLaListeDuProjetEstLisibleParLeDirecteurEtRefuseeAuChefDUnAutreProjet(): void
    {
        $projet = $this->base->creerProjet();
        $this->demandeOuverte($projet);
        $this->ouvrirSession('dominique-dp');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/arbitrages', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $liste = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($liste);
        self::assertCount(1, $liste);

        $autre = $this->base->creerProjet('alex-cp');
        $this->ouvrirSession('camille-cp');
        $this->client->request('GET', '/api/v1/projets/' . $autre . '/arbitrages', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(404);
    }

    public function testSansSessionLApiRepond401(): void
    {
        $this->repondre('018f0000-0000-7000-8000-000000000000', ['option' => 1]);

        self::assertResponseStatusCodeSame(401);
    }

    private function demandeOuverte(?string $projet = null): string
    {
        $projet ??= $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');
        $this->demander($projet, $this->corpsComplet());
        self::assertResponseStatusCodeSame(201);

        return self::texte($this->corps()['id']);
    }

    /** @return array<string, mixed> */
    private function corpsComplet(): array
    {
        return ['cause' => 'Réduire ou prolonger ?', 'options' => ['Réduire', 'Prolonger'], 'echeance' => '2027-02-05'];
    }

    /** @param array<string, mixed> $corps */
    private function demander(string $projet, array $corps): void
    {
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/arbitrages', $corps, ['HTTP_ACCEPT' => 'application/json']);
    }

    /** @param array<string, mixed> $corps */
    private function repondre(string $id, array $corps): void
    {
        $this->client->jsonRequest('POST', '/api/v1/arbitrages/' . $id . '/reponse', $corps, ['HTTP_ACCEPT' => 'application/json']);
    }

    private function nombre(): int
    {
        return $this->base->nombreArbitrages();
    }

    private static function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \UnexpectedValueException('Texte attendu.');
    }

    /** @return array<string, mixed> */
    private function corps(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
