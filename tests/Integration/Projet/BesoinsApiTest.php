<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-047 : GET et POST /api/v1/projets/{id}/besoins, DELETE /api/v1/projets/{id}/besoins/{besoinId} (CA-1 à CA-4) sur PostgreSQL réel.
final class BesoinsApiTest extends WebTestCase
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
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
        // Un profil connu (la liste des profils vient des collaborateurs).
        $this->base->creerCollaborateur('dev_back');
        $this->base->creerCollaborateur('qa');
    }

    public function testUnBesoinCompletEstDeclareParLeChefDeProjetDuProjet(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->declarer($projet, $this->corps());

        self::assertResponseStatusCodeSame(201);
        $besoin = $this->reponse();
        self::assertSame(['dev_back', '3.5', '2027-02-01', '2027-02-26', 'ferme', 'camille-cp'], [$besoin['profil'], $besoin['joursParSemaine'], $besoin['du'], $besoin['au'], $besoin['certitude'], $besoin['declarePar']]);
        self::assertSame(1, $this->nombre());
    }

    /** @return iterable<string, array{array<string, mixed>, list<string>}> */
    public static function saisiesInvalides(): iterable
    {
        yield 'vide' => [[], ['profil', 'jours', 'du', 'au', 'certitude']];
        yield 'profil inconnu' => [['profil' => 'cuisinier', 'jours' => '3', 'du' => '2027-02-01', 'au' => '2027-02-26', 'certitude' => 'ferme'], ['profil']];
        yield 'jours hors pas' => [['profil' => 'qa', 'jours' => '2.3', 'du' => '2027-02-01', 'au' => '2027-02-26', 'certitude' => 'ferme'], ['jours']];
        yield 'fin avant début' => [['profil' => 'qa', 'jours' => '2', 'du' => '2027-02-26', 'au' => '2027-02-01', 'certitude' => 'ferme'], ['au']];
        yield 'certitude inconnue' => [['profil' => 'qa', 'jours' => '2', 'du' => '2027-02-01', 'au' => '2027-02-26', 'certitude' => 'peut-être'], ['certitude']];
    }

    /**
     * @param array<string, mixed> $corps
     * @param list<string>         $champs
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('saisiesInvalides')]
    public function testUneSaisieInvalideRepond422AvecUnMessageParChampEtNEcritRien(array $corps, array $champs): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->declarer($projet, $corps);

        self::assertResponseStatusCodeSame(422);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        $detail = $this->reponse()['detail'];
        self::assertIsString($detail);
        foreach ($champs as $champ) {
            self::assertStringContainsString('« ' . $champ . ' »', $detail);
        }
        self::assertSame(0, $this->nombre());
    }

    // Audit sécurité S7 n° 4 : un POST sans Content-Type JSON (formulaire inter-sites) est refusé avant toute lecture.
    public function testUnCorpsQuiNEstPasDuJsonRepond415EtNEcritRien(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrirSession('camille-cp');

        $this->client->request('POST', '/api/v1/projets/' . $projet . '/besoins', $this->corps(), [], ['CONTENT_TYPE' => 'application/x-www-form-urlencoded']);

        self::assertResponseStatusCodeSame(415);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
        self::assertSame(0, $this->nombre());
    }

    public function testLeChefDUnAutreProjetEtLeDirecteurNeDeclarentPas(): void
    {
        $projet = $this->base->creerProjet('camille-cp');

        foreach (['alex-cp', 'dominique-dp'] as $profil) {
            $this->ouvrirSession($profil);
            $this->declarer($projet, $this->corps());
            // Hors périmètre : 404 ; le directeur voit le projet sans pouvoir déclarer : 403 (US-065).
            self::assertResponseStatusCodeSame('alex-cp' === $profil ? 404 : 403);
        }
        self::assertSame(0, $this->nombre());
    }

    public function testUnProjetInconnuRepond404EtSansSessionRepond401(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/projets/0194f1c2-0009-7000-8000-000000000009/besoins', $this->corps());
        self::assertResponseStatusCodeSame(401);

        $this->ouvrirSession('camille-cp');
        $this->declarer('0194f1c2-0009-7000-8000-000000000009', $this->corps());
        self::assertResponseStatusCodeSame(404);
    }

    public function testLaListeDitLeBesoinNonCouvertEtLeDirecteurPeutLaLire(): void
    {
        $projet = $this->base->creerProjet();
        $this->base->ajouterBesoin($projet, 'dev_back', '5', '2027-02-01', '2027-02-12');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('dev_back'), '2027-02-01', '2', 'ferme');
        $this->ouvrirSession('dominique-dp');

        $this->client->jsonRequest('GET', '/api/v1/projets/' . $projet . '/besoins');

        self::assertResponseIsSuccessful();
        $liste = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($liste);
        $liste = $liste['member'] ?? $liste['hydra:member'] ?? $liste;
        self::assertIsArray($liste);
        self::assertCount(1, $liste);
        $premier = $liste[0];
        self::assertIsArray($premier);
        self::assertSame(['non_couvert', '8.00'], [$premier['etat'], $premier['nonCouvert']]);
    }

    public function testLeChefDuProjetSupprimeSonBesoinEtPasceluiDUnAutreProjet(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $autre = $this->base->creerProjet('camille-cp');
        $besoin = $this->base->ajouterBesoin($projet, 'qa', '2', '2027-02-01', '2027-02-12');
        $this->ouvrirSession('camille-cp');

        $this->client->jsonRequest('DELETE', '/api/v1/projets/' . $autre . '/besoins/' . $besoin);
        self::assertResponseStatusCodeSame(404);
        self::assertSame(1, $this->nombre());

        $this->client->jsonRequest('DELETE', '/api/v1/projets/' . $projet . '/besoins/' . $besoin);
        self::assertResponseStatusCodeSame(204);
        self::assertSame(0, $this->nombre());
    }

    /** @return array<string, string> */
    private function corps(): array
    {
        return ['profil' => 'dev_back', 'jours' => '3.5', 'du' => '2027-02-01', 'au' => '2027-02-26', 'certitude' => 'ferme'];
    }

    /** @param array<string, mixed> $corps */
    private function declarer(string $projet, array $corps): void
    {
        $this->client->jsonRequest('POST', '/api/v1/projets/' . $projet . '/besoins', $corps);
    }

    /** @return array<string, mixed> */
    private function reponse(): array
    {
        $corps = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($corps);

        /** @var array<string, mixed> $corps */
        return $corps;
    }

    private function nombre(): int
    {
        $nombre = $this->connexion->fetchOne('SELECT COUNT(*) FROM besoin');
        self::assertIsInt($nombre);

        return $nombre;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
