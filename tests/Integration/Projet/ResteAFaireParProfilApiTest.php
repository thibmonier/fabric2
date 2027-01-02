<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Projet\Application\Staffing\ConfronterStaffingHandler;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-063 (ADR-014) : saisie par lot et profil (CA-1, CA-7), confrontation par profil dans GET /api/v1/projets/{id}/staffing (CA-2 à CA-6), sur PostgreSQL réel.
final class ResteAFaireParProfilApiTest extends WebTestCase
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
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
        $this->base->creerCollaborateur('qa');
        $this->base->creerCollaborateur('ux');
    }

    public function testDeuxSaisiesParProfilSHistorisentEtLeResteDuLotEstLeurSomme(): void
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->ouvrirSession();

        $this->poster($lot, ['jours' => '24', 'profil' => 'qa', 'commentaire' => 'Recette']);
        self::assertResponseStatusCodeSame(201);
        self::assertSame('qa', $this->corps()['profil']);
        $this->poster($lot, ['jours' => '16', 'profil' => 'ux']);

        self::assertSame(2, $this->base->nombreRestesAFaire());
        self::assertSame('40.00', $this->resteDuProjet($projet));
        $this->client->request('GET', '/api/v1/lots/' . $lot . '/restes-a-faire', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertSame(['ux', 'qa'], array_map(static fn(mixed $s): mixed => \is_array($s) ? $s['profil'] : null, $this->liste()));
    }

    public function testUneSaisieSansProfilResteSansProfil(): void
    {
        $lot = $this->base->creerLot($this->base->creerProjet('camille-cp'), '10');
        $this->ouvrirSession();

        $this->poster($lot, ['jours' => '5']);

        self::assertNull($this->corps()['profil']);
    }

    public function testUneSaisieParProfilRemplaceLaSaisieSansProfilDuLotDansLesIndicateurs(): void
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterResteAFaire($lot, '40', '2026-12-01T09:00:00+01:00');
        $this->base->ajouterResteAFaire($lot, '24', '2026-12-02T09:00:00+01:00', 'qa');
        $this->base->ajouterResteAFaire($lot, '16', '2026-12-02T09:00:00+01:00', 'ux');
        $this->ouvrirSession();

        self::assertSame('40.00', $this->resteDuProjet($projet), 'Le 40 j sans profil est remplacé, pas ajouté (80 j).');
    }

    public function testUnProfilHorsReferentielOuDesJoursNegatifsRepondent422SurLeChamp(): void
    {
        $lot = $this->base->creerLot($this->base->creerProjet('camille-cp'), '10');
        $this->ouvrirSession();

        $this->poster($lot, ['jours' => '5', 'profil' => 'astronaute']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('profil', $this->detail());

        $this->poster($lot, ['jours' => '-5', 'profil' => 'qa']);
        self::assertResponseStatusCodeSame(422);
        self::assertStringContainsString('jours', $this->detail());

        $this->poster($lot, ['jours' => '5', 'profil' => 12]);
        self::assertResponseStatusCodeSame(422);
        self::assertSame(0, $this->base->nombreRestesAFaire());
    }

    public function testLaConfrontationParProfilDitLeManqueLaFinEtLeNonVentile(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $lot = $this->base->creerLot($projet, '200');
        $lotLibre = $this->base->creerLot($projet, '50', 'Hors profil');
        $this->base->ajouterResteAFaire($lot, '62', profilCode: 'qa');
        $this->base->ajouterResteAFaire($lot, '10', profilCode: 'ux');
        $this->base->ajouterResteAFaire($lotLibre, '8');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(0), '40');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(1), '10', 'provisoire');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('ux'), self::lundi(7), '10');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('devops'), self::lundi(0), '3');
        $this->ouvrirSession();

        $confrontation = $this->confrontation($projet);
        /** @var array<string, array<string, mixed>> $profils */
        $profils = array_column($confrontation['profils'], null, 'profil');
        self::assertSame(['62.00', '40.00', '10.00', '22.00', '12.00', false], [$profils['qa']['resteAFaire'], $profils['qa']['ferme'], $profils['qa']['provisoire'], $profils['qa']['ecartFerme'], $profils['qa']['ecartAvecProvisoire'], $profils['qa']['couvert']]);
        self::assertSame('12.00', $profils['qa']['manque']);
        self::assertArrayNotHasKey('dateFinResultante', $profils['qa']);
        self::assertTrue($profils['ux']['couvert']);
        self::assertSame(self::lundi(7), $profils['ux']['dateFinResultante']);
        self::assertNull($profils['devops']['resteAFaire'], 'Reste à faire non saisi : jamais zéro.');
        self::assertArrayNotHasKey('ecartFerme', $profils['devops']);
        self::assertSame('8.00', $confrontation['nonVentile']);
        self::assertSame(['80.00', '20.00'], [$confrontation['total']['resteAFaire'], $confrontation['total']['ecartAvecProvisoire']], 'Total : profils saisis (72) et non ventilé (8), sans les 3 j du profil sans reste à faire.');
    }

    public function testPariteAvecLeHandlerDeLEcran(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $this->base->ajouterResteAFaire($this->base->creerLot($projet, '200'), '30', profilCode: 'qa');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(0), '12');
        $this->ouvrirSession();

        $api = $this->confrontation($projet);
        $ecran = self::getContainer()->get(ConfronterStaffingHandler::class)($projet)->parProfil;

        self::assertSame($ecran->ligne('qa')?->ecart?->ecartFermeTexte(), $api['profils'][0]['ecartFerme']);
        self::assertSame($ecran->total?->ecart?->resteAFaireTexte(), $api['total']['resteAFaire']);
    }

    public function testSansResteAFaireLeTotalEtLeNonVentileSontAbsents(): void
    {
        $projet = $this->base->creerProjet('camille-cp');
        $this->base->ajouterAffectation($projet, $this->base->creerCollaborateur('qa'), self::lundi(0), '5');
        $this->ouvrirSession();

        $confrontation = $this->confrontation($projet);

        self::assertArrayNotHasKey('total', $confrontation);
        self::assertArrayNotHasKey('nonVentile', $confrontation);
        self::assertNull($confrontation['profils'][0]['resteAFaire']);
    }

    private function resteDuProjet(string $projet): string
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        $indicateurs = $this->corps();
        $reste = $indicateurs['resteAFaire'];
        self::assertIsArray($reste);
        self::assertIsString($reste['jours']);

        return $reste['jours'];
    }

    /** @return array{profils: list<array<string, mixed>>, nonVentile: string, total: array<string, mixed>} */
    private function confrontation(string $projet): array
    {
        $confrontation = $this->staffing($projet)['confrontationParProfil'];
        self::assertIsArray($confrontation);

        /** @var array{profils: list<array<string, mixed>>, nonVentile: string, total: array<string, mixed>} $confrontation */
        return $confrontation;
    }

    private function detail(): string
    {
        $detail = $this->corps()['detail'] ?? null;
        self::assertIsString($detail);

        return $detail;
    }

    /** @return array<string, mixed> */
    private function staffing(string $projet): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();

        return $this->corps();
    }

    /** @param array<string, mixed> $corps */
    private function poster(string $lot, array $corps): void
    {
        $this->client->jsonRequest('POST', '/api/v1/lots/' . $lot . '/restes-a-faire', $corps, ['HTTP_ACCEPT' => 'application/json']);
    }

    private static function lundi(int $decalage): string
    {
        return HorlogeFigee::relatif('monday this week')->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }

    /** @return array<string, mixed> */
    private function corps(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }

    /** @return list<mixed> */
    private function liste(): array
    {
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        return array_values($donnees);
    }

    private function ouvrirSession(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        self::assertResponseStatusCodeSame(201);
    }
}
