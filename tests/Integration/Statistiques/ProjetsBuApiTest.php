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

// US-057 : GET /api/v1/bu/projets (CA-1 à CA-7), droit BU_VOIR_PROJETS, masquage des coûts sur l'API, erreurs RFC 9457.
/**
 * @phpstan-type Projet array{id: string, nom: string, client: string, chefProjet: string, type: string, sante: ?string, vendu: string, consomme: string, resteAFaire: ?string, atterrissage: ?string, derive: ?string, margeFinale: ?string, margeVendue: ?string, prochainJalon: ?string}
 * @phpstan-type Dashboard array{id: string, sante: ?string, type: ?string, client: ?string, chefProjet: ?string, masque: ?string, repartition: array{critiques: int, aSurveiller: int, sousControle: int, nonEvalues: int}, atterrissage: array{jours: ?string, vendu: ?string, sansResteAFaire: int, derive: ?string}, margeATerminaison: ?string, margeVendue: ?string, seuilsDerive: array{orange: string, rouge: string}, projets: list<Projet>, nuage: list<array{id: string, nom: string, derive: string, marge: string}>, horsNuage: list<array{id: string, nom: string, raison: string}>}
 */
final class ProjetsBuApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($connexion);
        $this->base->definirCoutProfil('dev', '300');
        $this->projet = $this->base->creerProjet(montantContrat: '100000', coutPrevu: '60000');
        $lot = $this->base->creerLot($this->projet, '100');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $this->projet, $lot, HorlogeFigee::jour('-14 days'), '50');
        $connexion->insert('fait_quotidien_projet', ['projet_id' => $this->projet, 'jour' => HorlogeFigee::jour('-7 days'), 'consomme_jours' => '50', 'raf_jours' => '62.5', 'statut_calcule' => 'complet', 'sante_calculee' => 'rouge']);
    }

    public function testCA1LeDirecteurObtientLaSanteLAtterrissageTotalEtLesMarges(): void
    {
        $this->ouvrirSession('dominique-dp');

        $d = $this->dashboard();

        self::assertSame('projets', $d['id']);
        self::assertSame(['critiques' => 1, 'aSurveiller' => 0, 'sousControle' => 0, 'nonEvalues' => 0], $d['repartition']);
        self::assertSame(['112.50', '100.00', 0, '12.50'], [$d['atterrissage']['jours'], $d['atterrissage']['vendu'], $d['atterrissage']['sansResteAFaire'], $d['atterrissage']['derive']]);
        self::assertSame(['orange' => '5.00', 'rouge' => '10.00'], $d['seuilsDerive']);
        self::assertNull($d['masque']);
        self::assertNotNull($d['margeATerminaison']);
        self::assertNotNull($d['margeVendue']);
    }

    public function testCA4LesProjetsActifsPortentLeursChiffresEtLeNuageLeursPoints(): void
    {
        $this->ouvrirSession('dominique-dp');

        $d = $this->dashboard();

        self::assertCount(1, $d['projets']);
        self::assertSame([$this->projet, 'critique', '100.00', '50.00', '62.50', '112.50', '12.50', 'camille-cp', 'forfait'], [$d['projets'][0]['id'], $d['projets'][0]['sante'], $d['projets'][0]['vendu'], $d['projets'][0]['consomme'], $d['projets'][0]['resteAFaire'], $d['projets'][0]['atterrissage'], $d['projets'][0]['derive'], $d['projets'][0]['chefProjet'], $d['projets'][0]['type']]);
        self::assertNotNull($d['projets'][0]['margeFinale']);
        self::assertSame([$this->projet, '12.50'], [$d['nuage'][0]['id'], $d['nuage'][0]['derive']]);
        self::assertSame([], $d['horsNuage'], 'Le projet est dans le nuage : aucun projet absent.');
    }

    public function testLesFiltresSanteTypeClientEtChefRestreignentLaReponse(): void
    {
        $this->ouvrirSession('dominique-dp');

        self::assertCount(0, $this->dashboard('?sante=sous_controle')['projets']);
        self::assertCount(0, $this->dashboard('?type=regie')['projets']);
        self::assertCount(0, $this->dashboard('?chefProjet=alex-cp')['projets']);
        self::assertCount(1, $this->dashboard('?sante=critique&type=forfait&chefProjet=camille-cp')['projets']);
    }

    public function testCA5LesCoutsMasquesALAdministrateurSupprimentMargesNuageEtMargeFinale(): void
    {
        $this->ouvrirSession('admin');

        $d = $this->dashboard();

        self::assertStringStartsWith('Masqué', (string) $d['masque']);
        self::assertNull($d['margeATerminaison']);
        self::assertNull($d['margeVendue']);
        self::assertSame([], $d['nuage']);
        self::assertSame([], $d['horsNuage'], 'Coûts masqués : aucune raison d\'absence qui laisserait deviner une marge.');
        self::assertNull($d['projets'][0]['margeFinale']);
        self::assertNull($d['projets'][0]['margeVendue']);
        self::assertSame('12.50', $d['projets'][0]['derive'], 'La dérive n\'est pas un coût.');
        self::assertSame(0, preg_match('/"marge\w*":"-?[0-9.]+"/', (string) $this->client->getResponse()->getContent()), 'Aucune valeur de marge dans la réponse.');
    }

    public function testCA6LeChefDeProjetEstRefuseEnProblemeRfc9457(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/bu/projets', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
    }

    public function testSansSessionRepond401(): void
    {
        $this->client->request('GET', '/api/v1/bu/projets', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUnParametreHorsDesListesFermeesEstRefuseEnProblemeRfc9457(): void
    {
        $this->ouvrirSession('dominique-dp');

        foreach (['?sante=grave', '?type=tma', '?client=pas-un-identifiant', '?chefProjet=a%20b'] as $requete) {
            $this->client->request('GET', '/api/v1/bu/projets' . $requete, server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(422, $requete);
            self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
        }
    }

    public function testCA7SansProjetActifChaqueBlocEstVideJamaisZero(): void
    {
        self::getContainer()->get(Connection::class)->executeStatement("UPDATE projet SET fin_prevue = '2020-01-01'");
        $this->ouvrirSession('dominique-dp');

        $d = $this->dashboard();

        self::assertSame([], $d['projets']);
        self::assertSame([null, null, null], [$d['atterrissage']['jours'], $d['atterrissage']['derive'], $d['margeATerminaison']]);
    }

    /** @return Dashboard */
    private function dashboard(string $requete = ''): array
    {
        $this->client->request('GET', '/api/v1/bu/projets' . $requete, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var Dashboard */
        return $donnees;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
