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
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-020 : GET /api/v1/bu/chiffres?mois=AAAA-MM (CA-1 à CA-5), droit BU_VOIR_CHIFFRES, masquage des coûts, erreurs RFC 9457.
/**
 * @phpstan-type Point array{mois: string, valeur: ?string}
 * @phpstan-type Chiffre array{code: string, operandes: list<array{libelle: string, valeur: ?string, unite: string}>, libelle: string, unite: string, formule: string, valeur: ?string, cible: ?array{min: ?string, max: ?string}, niveau: ?string, niveauLibelle: ?string, disponible: bool, masque: ?string, fraicheur: ?string, tendance: list<Point>}
 * @phpstan-type Chiffres array{id: string, mois: string, fin: string, joursOuvresEcoules: int, joursOuvresDuMois: int, effectif: int, chiffres: list<Chiffre>}
 */
final class ChiffresBuApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private string $mois;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        // Le mois précédent est clos : ses chiffres ne dépendent pas du jour du test.
        $this->mois = (HorlogeFigee::relatif('first day of last month'))->format('Y-m');
    }

    public function testCA1LeDirecteurObtientLesHuitChiffresDuMoisAvecLeurCible(): void
    {
        $this->peuplerLeMois();
        $this->ouvrirSession('dominique-dp');

        $donnees = $this->chiffres();

        self::assertSame(['chiffres-bu', $this->mois], [$donnees['id'], $donnees['mois']]);
        self::assertSame(['tace', 'intercontrat', 'conges', 'ca_produit', 'marge', 'tjm_realise', 'carnet', 'facturation'], array_column($donnees['chiffres'], 'code'));
        self::assertSame('85.00', $this->chiffre($donnees, 'tace')['cible']['min'] ?? null);
        self::assertSame(['min' => '240000.00', 'max' => '320000.00'], $this->chiffre($donnees, 'ca_produit')['cible']);
        self::assertNull($this->chiffre($donnees, 'carnet')['cible']);
        self::assertSame('10000.00', $this->chiffre($donnees, 'ca_produit')['valeur']);
        self::assertSame('40.00', $this->chiffre($donnees, 'marge')['valeur']);
        self::assertSame('500.00', $this->chiffre($donnees, 'tjm_realise')['valeur']);
        self::assertSame('12000.00', $this->chiffre($donnees, 'facturation')['valeur']);
        self::assertSame(['Jours facturés', 'Jours disponibles'], array_column($this->chiffre($donnees, 'tace')['operandes'], 'libelle'));
        self::assertSame(2, $donnees['effectif'], 'Deux personnes facturables.');
        self::assertGreaterThanOrEqual($donnees['joursOuvresEcoules'], $donnees['joursOuvresDuMois']);
    }

    public function testCA2UnTaceSousLaCibleEstSignaleAvecUnLibelle(): void
    {
        $this->peuplerLeMois();
        $this->ouvrirSession('dominique-dp');

        $tace = $this->chiffre($this->chiffres(), 'tace');

        self::assertSame('sous', $tace['niveau']);
        self::assertSame('Sous la cible', $tace['niveauLibelle']);
        self::assertTrue($tace['disponible']);
    }

    public function testCA3LaTendanceDonneSixMoisEtLaFormuleAccompagneLeChiffre(): void
    {
        $this->peuplerLeMois();
        $this->ouvrirSession('dominique-dp');

        $tace = $this->chiffre($this->chiffres(), 'tace');

        self::assertCount(6, $tace['tendance']);
        self::assertSame($this->mois, $tace['tendance'][5]['mois']);
        self::assertNotNull($tace['tendance'][5]['valeur']);
        self::assertNull($tace['tendance'][0]['valeur']);
        self::assertStringContainsString('jours facturables', $tace['formule']);
    }

    public function testCA5UnMoisSansImportDeTempsDonneDesChiffresNonDisponiblesAvecLaFraicheur(): void
    {
        $this->base->creerProjet();
        $source = self::getContainer()->get(Connection::class)->fetchOne('SELECT id FROM source LIMIT 1');
        self::getContainer()->get(Connection::class)->insert('import', [
            'id' => Uuid::v7()->toRfc4122(), 'type_objet' => 'temps', 'statut' => 'applique', 'lignes' => 1,
            'recu_le' => '2020-02-03T06:00:00+01:00', 'applique_le' => '2020-02-03T06:00:00+01:00', 'source_id' => $source,
        ]);
        $this->ouvrirSession('dominique-dp');

        $tace = $this->chiffre($this->chiffres('2020-01'), 'tace');

        self::assertNull($tace['valeur']);
        self::assertFalse($tace['disponible']);
        self::assertNull($tace['niveau']);
        self::assertStringStartsWith('2020-02-03T', (string) $tace['fraicheur']);
    }

    public function testLesCoutsSontMasquesALAdministrateur(): void
    {
        $this->peuplerLeMois();
        $this->ouvrirSession('admin');

        $donnees = $this->chiffres();

        foreach (['ca_produit', 'marge', 'tjm_realise'] as $code) {
            $chiffre = $this->chiffre($donnees, $code);
            self::assertNull($chiffre['valeur'], $code);
            self::assertSame([], $chiffre['operandes'], $code);
            self::assertStringStartsWith('Masqué', (string) $chiffre['masque'], $code);
            self::assertNull($chiffre['tendance'][5]['valeur'], $code);
        }
        self::assertNotNull($this->chiffre($donnees, 'tace')['valeur']);
    }

    public function testCA4LeChefDeProjetEstRefuseEnProblemeRfc9457(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/bu/chiffres', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
    }

    public function testSansSessionRepond401(): void
    {
        $this->client->request('GET', '/api/v1/bu/chiffres', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUnMoisInvalideOuFuturEstRefuseEnProblemeRfc9457(): void
    {
        $this->ouvrirSession('dominique-dp');

        foreach (['2026-13', 'decembre', '12/2026', '2999-01'] as $mois) {
            $this->client->request('GET', '/api/v1/bu/chiffres?mois=' . $mois, server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(422, $mois);
            self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
        }
    }

    /** Deux personnes, deux jours de travail de 10 jours chacun le premier lundi et mardi du mois précédent : CA 10 000 €, coût 6 000 €, 12 000 € facturés. */
    private function peuplerLeMois(): void
    {
        $this->base->definirCoutProfil('dev', '300');
        $projet = $this->base->creerProjet(montantContrat: '100000');
        $lot = $this->base->creerLot($projet, '200');
        $lundi = (new \DateTimeImmutable($this->mois . '-01'))->modify('first monday of this month');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $lot, $lundi->format('Y-m-d'), '10');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $lot, $lundi->modify('+1 day')->format('Y-m-d'), '10');
        $this->base->ajouterEcheance($projet, 'Jalon 1', $lundi->format('Y-m-d'), '12000', 'facturee', $lundi->format('Y-m-d'));
    }

    /** @return Chiffres */
    private function chiffres(?string $mois = null): array
    {
        $this->client->request('GET', '/api/v1/bu/chiffres?mois=' . ($mois ?? $this->mois), server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var Chiffres */
        return $donnees;
    }

    /**
     * @param Chiffres $donnees
     *
     * @return Chiffre
     */
    private function chiffre(array $donnees, string $code): array
    {
        foreach ($donnees['chiffres'] as $chiffre) {
            if ($code === $chiffre['code']) {
                return $chiffre;
            }
        }

        throw new \LogicException($code);
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
