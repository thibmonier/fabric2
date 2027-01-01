<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-008 : marges dans GET /api/v1/projets/{id}/indicateurs (CA-1 à CA-5), masquage appliqué avant sérialisation pour le CP.
/**
 * @phpstan-type Marge array{pourcentage: ?string, statut: string, raison: ?string, formule: string, termes: array<string, ?string>, montant?: ?string}
 * @phpstan-type Ecart array{points: ?string, statut: string, libelle: string}
 * @phpstan-type Marges array{vendue: Marge, aTerminaison: Marge, ecart: Ecart} */
final class MargesApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const string RAISON = 'Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d\'une personne.';

    private KernelBrowser $client;
    private CasMarges $cas;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->cas = new CasMarges(new BaseProjets(self::getContainer()->get(Connection::class)));
    }

    public function testLeDirecteurVoitLesDeuxMargesAvecLaFormuleEtLesTermes(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->ouvrirSession('dominique-dp');

        $marges = $this->marges($projet);

        self::assertSame('30.00', $marges['vendue']['pourcentage']);
        self::assertSame('calcule', $marges['vendue']['statut']);
        self::assertSame('(montant_contrat - cout_prevu) / montant_contrat', $marges['vendue']['formule']);
        self::assertSame(['montant_contrat' => '100000.00', 'cout_prevu' => '70000.00'], $marges['vendue']['termes']);
        self::assertSame('58.00', $marges['aTerminaison']['pourcentage']);
        self::assertSame('(montant_contrat - cout_consomme - cout_reste_a_faire - achats) / montant_contrat', $marges['aTerminaison']['formule']);
        self::assertSame(
            ['montant_contrat' => '100000.00', 'cout_consomme' => '24000.00', 'cout_reste_a_faire' => '8000.00', 'achats' => '10000.00'],
            $marges['aTerminaison']['termes'],
        );
    }

    public function testUs045LeDirecteurVoitLeMontantDeLaMargeATerminaisonEnEuros(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->ouvrirSession('dominique-dp');

        // 100 000 − 24 000 − 8 000 − 10 000 = 58 000 € (58 %).
        self::assertSame('58000.00', $this->marges($projet)['aTerminaison']['montant'] ?? null);
    }

    public function testUs045LeMontantEstMasqueAvecLaMarge(): void
    {
        [$projet] = $this->cas->avecPersonnes(2);
        $this->ouvrirSession('camille-cp');

        $marges = $this->marges($projet);

        self::assertArrayHasKey('montant', $marges['aTerminaison']);
        self::assertNull($marges['aTerminaison']['montant']);
        self::assertStringNotContainsString('74000', (string) $this->client->getResponse()->getContent());
    }

    public function testLeDirecteurVoitLesValeursMemeSurDeuxPersonnes(): void
    {
        [$projet] = $this->cas->avecPersonnes(2);
        $this->ouvrirSession('dominique-dp');

        $marge = $this->marges($projet)['aTerminaison'];

        self::assertSame('74.00', $marge['pourcentage']);
        self::assertSame('8000.00', $marge['termes']['cout_consomme']);
        self::assertNull($marge['raison']);
    }

    public function testLeChefDeProjetVoitLesDeuxMargesSurSixPersonnesSansCoutParPersonne(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->ouvrirSession('camille-cp');

        $marges = $this->marges($projet);

        self::assertSame('30.00', $marges['vendue']['pourcentage']);
        self::assertSame('58.00', $marges['aTerminaison']['pourcentage']);
        self::assertSame('calcule', $marges['aTerminaison']['statut']);
        $corps = (string) $this->client->getResponse()->getContent();
        foreach (['"400', 'cout_journalier', 'coutJournalier', 'collaborateur', 'COL-'] as $interdit) {
            self::assertStringNotContainsString($interdit, $corps, 'Aucun coût ni nom par personne dans l\'API.');
        }
    }

    public function testSurTroisPersonnesLeChefDeProjetVoitEncoreLesMarges(): void
    {
        [$projet] = $this->cas->avecPersonnes(3);
        $this->ouvrirSession('camille-cp');

        self::assertSame('calcule', $this->marges($projet)['aTerminaison']['statut']);
    }

    public function testSurDeuxPersonnesLeCoutEtLaMargeATerminaisonSontMasquesAvecLaRaison(): void
    {
        [$projet] = $this->cas->avecPersonnes(2);
        $this->ouvrirSession('camille-cp');

        $marges = $this->marges($projet);

        $marge = $marges['aTerminaison'];
        self::assertSame('masque', $marge['statut']);
        self::assertNull($marge['pourcentage']);
        self::assertSame(self::RAISON, $marge['raison']);
        self::assertSame(['montant_contrat' => null, 'cout_consomme' => null, 'cout_reste_a_faire' => null, 'achats' => null], $marge['termes']);
        self::assertSame('masque', $marges['ecart']['statut']);
        self::assertNull($marges['ecart']['points']);
        self::assertSame('30.00', $marges['vendue']['pourcentage']);
        // Le coût (8 000 €) et la marge (74 %) n'apparaissent nulle part dans la réponse : masquage avant sérialisation.
        $corps = (string) $this->client->getResponse()->getContent();
        foreach (['8000', '16000', '74.00', '74,00'] as $secret) {
            self::assertStringNotContainsString($secret, $corps);
        }
    }

    public function testSansMontantDeContratLesMargesSontNonCalculablesSansErreur(): void
    {
        [$projet] = $this->cas->avecPersonnes(6, montant: null);
        $this->ouvrirSession('camille-cp');

        $marges = $this->marges($projet);

        foreach (['vendue', 'aTerminaison'] as $nom) {
            self::assertSame('non_calculable', $marges[$nom]['statut'], $nom);
            self::assertNull($marges[$nom]['pourcentage'], $nom);
        }
        self::assertSame('non_calculable', $marges['ecart']['statut']);
        self::assertResponseStatusCodeSame(200);
    }

    public function testUnEcartDeHuitPointsOuPlusEstRougeAvecUnLibelle(): void
    {
        // coût prévu 40 000 € (marge vendue 60 %), achats 30 000 € : marge à terminaison 38 %, 22 points sous la vendue
        [$projet] = $this->cas->avecPersonnes(6, coutPrevu: '40000', achats: '30000');
        $this->ouvrirSession('camille-cp');

        $ecart = $this->marges($projet)['ecart'];

        self::assertSame('rouge', $ecart['statut']);
        self::assertSame('22.00', $ecart['points']);
        self::assertSame('Rouge : la marge à terminaison est trop sous la marge vendue', $ecart['libelle']);
    }

    public function testUneMargeATerminaisonAuDessusDeLaVendueNEstPasRouge(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->ouvrirSession('camille-cp');

        $ecart = $this->marges($projet)['ecart'];

        self::assertSame('normal', $ecart['statut']);
        self::assertSame('-28.00', $ecart['points']);
    }

    public function testLeChefDeProjetResteRefuseSurLeProjetDUnAutre(): void
    {
        [$projet] = $this->cas->avecPersonnes(6, chef: 'alex-cp');
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertStringNotContainsString('marges', (string) $this->client->getResponse()->getContent());
    }

    /** @return Marges */
    private function marges(string $projet): array
    {
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);
        self::assertIsArray($donnees['marges'] ?? null);

        /** @var Marges */
        return $donnees['marges'];
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
