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

// US-048 : GET /api/v1/bu/finance?periode=&client=&type= (CA-1 à CA-6), droit BU_VOIR_FINANCE, masquage des coûts, erreurs RFC 9457.
/**
 * @phpstan-type Mois array{mois: string, caProduit: ?string, facture: ?string, aFacturer: ?string}
 * @phpstan-type Projet array{id: string, nom: string, client: string, contrat: string, produit: ?string, facture: ?string, resteAFacturer: ?string, avance: ?string, margeVendue: ?string, margeATerminaison: ?string, ecartPoints: ?string, margePerdue: ?string, statut: ?string}
 * @phpstan-type Finance array{id: string, periode: string, client: ?string, type: ?string, chefProjet: ?string, masque: ?string, cible: ?array{min: ?string, max: ?string}, caProduit: ?string, niveauCa: ?string, margeATerminaison: ?string, margeVendue: ?string, carnet: ?string, joursSignes: ?string, resteAFacturer: ?string, avance: ?string, retard: array{echeances: int, montant: ?string, projet: ?string, libelle: ?string, jours: int}, aEmettre: array{nombre: int, total: ?string, echeances: list<array{projet: string, date: string, montant: string, joursRetard: int}>}, poidsClients: array{nombre: int, partCumulee: int, clients: list<array{nom: string, montant: string, pourcent: int}>}, mois: list<Mois>, projets: list<Projet>, margePerdueTotale: ?string, projetsSousMarge: ?list<Projet>}
 */
final class FinanceApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private string $moisDernier;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->moisDernier = (HorlogeFigee::relatif('first day of last month'))->format('Y-m');
        $this->peuplerLeMoisDernier();
    }

    public function testCA1LeDirecteurObtientLesTuilesLesMoisEtLesProjets(): void
    {
        $this->ouvrirSession('dominique-dp');

        $finance = $this->finance();

        self::assertSame(['finance', '12_mois', null, null], [$finance['id'], $finance['periode'], $finance['client'], $finance['type']]);
        self::assertSame(['240000.00', '320000.00'], [$finance['cible']['min'] ?? null, $finance['cible']['max'] ?? null]);
        self::assertCount(12, $finance['mois']);
        self::assertSame($this->moisDernier, $finance['mois'][10]['mois']);
        self::assertSame(['10000.00', '12000.00', null], [$finance['mois'][10]['caProduit'], $finance['mois'][10]['facture'], $finance['mois'][10]['aFacturer']]);
        self::assertCount(1, $finance['projets']);
        self::assertSame(['100000.00', '10000.00', '12000.00', '0.00', '2000.00'], [$finance['projets'][0]['contrat'], $finance['projets'][0]['produit'], $finance['projets'][0]['facture'], $finance['projets'][0]['resteAFacturer'], $finance['projets'][0]['avance']]);
        self::assertSame(['0', null], [(string) $finance['retard']['echeances'], $finance['retard']['montant']]);
    }

    public function testLesFacturesAEmettreEtLePoidsDesClientsSontDansLaMemeReponseQueLEcran(): void
    {
        $this->base->ajouterEcheance($this->projet, 'Jalon en retard', HorlogeFigee::jour('-8 days'), '14400');
        $this->base->ajouterEcheance($this->projet, 'Jalon à venir', HorlogeFigee::jour('+20 days'), '28350', 'prevue');
        $this->ouvrirSession('dominique-dp');

        $finance = $this->finance();

        self::assertSame([2, '42750.00'], [$finance['aEmettre']['nombre'], $finance['aEmettre']['total']]);
        self::assertSame([HorlogeFigee::jour('-8 days'), '14400.00', 8], [$finance['aEmettre']['echeances'][0]['date'], $finance['aEmettre']['echeances'][0]['montant'], $finance['aEmettre']['echeances'][0]['joursRetard']]);
        self::assertSame(0, $finance['aEmettre']['echeances'][1]['joursRetard']);
        self::assertSame([1, 100, 'Client de test', '100000.00', 100], [$finance['poidsClients']['nombre'], $finance['poidsClients']['partCumulee'], $finance['poidsClients']['clients'][0]['nom'], $finance['poidsClients']['clients'][0]['montant'], $finance['poidsClients']['clients'][0]['pourcent']]);
    }

    public function testLesDeuxBlocsSontVidesSansEcheanceNiContratActif(): void
    {
        self::getContainer()->get(Connection::class)->executeStatement('UPDATE projet SET montant_contrat = NULL');
        $this->ouvrirSession('dominique-dp');

        $finance = $this->finance();

        self::assertSame([0, null, []], [$finance['aEmettre']['nombre'], $finance['aEmettre']['total'], $finance['aEmettre']['echeances']]);
        self::assertSame([0, 0, []], [$finance['poidsClients']['nombre'], $finance['poidsClients']['partCumulee'], $finance['poidsClients']['clients']]);
    }

    public function testCA3LesMargesDuProjetEtLeTotalDeLaMargePerdueSontDonnes(): void
    {
        $this->ouvrirSession('dominique-dp');

        $finance = $this->finance();

        // Vendue 40 % ; à terminaison : (100 000 − 6 000 − 54 000 − 1 000) / 100 000 = 39 % ; 1 point perdu = 1 000 €.
        self::assertSame(['40.00', '39.00', '1.00', '1000.00', 'conforme'], [$finance['projets'][0]['margeVendue'], $finance['projets'][0]['margeATerminaison'], $finance['projets'][0]['ecartPoints'], $finance['projets'][0]['margePerdue'], $finance['projets'][0]['statut']]);
        self::assertSame('1000.00', $finance['margePerdueTotale']);
        self::assertNull($finance['masque']);
    }

    public function testLesProjetsSousLeurMargeVendueSontListesAvecLeurMontantPerdu(): void
    {
        $this->ouvrirSession('dominique-dp');

        $finance = $this->finance();

        self::assertCount(1, $finance['projetsSousMarge'] ?? []);
        self::assertSame(['1000.00', '40.00', '39.00', '1.00'], [$finance['projetsSousMarge'][0]['margePerdue'] ?? null, $finance['projetsSousMarge'][0]['margeVendue'] ?? null, $finance['projetsSousMarge'][0]['margeATerminaison'] ?? null, $finance['projetsSousMarge'][0]['ecartPoints'] ?? null]);
        self::assertSame($finance['margePerdueTotale'], $finance['projetsSousMarge'][0]['margePerdue'] ?? null);
    }

    public function testCA4LesFiltresPeriodeClientEtTypeSontAppliques(): void
    {
        $this->ouvrirSession('dominique-dp');
        $autre = $this->base->creerClient('Banque du Littoral');

        $trimestre = $this->finance('?periode=trimestre');
        $filtre = $this->finance('?client=' . $autre);
        $regie = $this->finance('?type=regie');

        self::assertSame('trimestre', $trimestre['periode']);
        self::assertLessThanOrEqual(3, \count($trimestre['mois']));
        self::assertSame(['id' => 'finance', 'client' => $autre], ['id' => $filtre['id'], 'client' => $filtre['client']]);
        self::assertSame([], $filtre['projets']);
        self::assertSame([], $regie['projets']);
        self::assertNull($filtre['carnet']);
    }

    // US-058 CA-2 : le chef de projet filtre l'API Finance et la réponse le rappelle.
    public function testUS058LeChefDeProjetFiltreLAPIEtEstRappeleDansLaReponse(): void
    {
        $this->ouvrirSession('dominique-dp');

        $chef = $this->finance('?chefProjet=alex-cp');
        $sans = $this->finance('');

        self::assertSame('alex-cp', $chef['chefProjet']);
        self::assertSame([], $chef['projets']);
        self::assertNull($sans['chefProjet']);
        self::assertNotSame([], $sans['projets']);
    }

    public function testCA5LesCoutsMasquesALAdministrateurSupprimentToutesLesMarges(): void
    {
        $this->ouvrirSession('admin');

        $finance = $this->finance();

        self::assertStringStartsWith('Masqué', (string) $finance['masque']);
        self::assertSame([null, null, null], [$finance['margeATerminaison'], $finance['margeVendue'], $finance['margePerdueTotale']]);
        self::assertSame([null, null, null, null, null], [$finance['projets'][0]['margeVendue'], $finance['projets'][0]['margeATerminaison'], $finance['projets'][0]['ecartPoints'], $finance['projets'][0]['margePerdue'], $finance['projets'][0]['statut']]);
        self::assertSame('12000.00', $finance['projets'][0]['facture']);
        self::assertNull($finance['projetsSousMarge']);
        self::assertStringNotContainsString('39.00', (string) $this->client->getResponse()->getContent());
    }

    public function testLeCaProduitEstMasqueALAdministrateurPartoutDansLaReponse(): void
    {
        $this->ouvrirSession('admin');

        $finance = $this->finance();

        self::assertSame([null, null, null, null, null], [$finance['caProduit'], $finance['niveauCa'], $finance['cible'], $finance['resteAFacturer'], $finance['avance']]);
        self::assertSame([null, null, null], [$finance['projets'][0]['produit'], $finance['projets'][0]['resteAFacturer'], $finance['projets'][0]['avance']]);
        foreach ($finance['mois'] as $mois) {
            self::assertNull($mois['caProduit']);
        }
        self::assertSame('12000.00', $finance['projets'][0]['facture']);
        // Le CA produit du mois dernier (10 000 €) ne figure nulle part, sous aucune clé.
        self::assertStringNotContainsString('10000.00', (string) $this->client->getResponse()->getContent());
    }

    public function testLeDirecteurGardeLeCaProduitSaCibleEtLeResteAFacturer(): void
    {
        $this->ouvrirSession('dominique-dp');

        $finance = $this->finance();

        self::assertSame(['10000.00', '10000.00', '0.00', '2000.00'], [$finance['mois'][10]['caProduit'], $finance['projets'][0]['produit'], $finance['projets'][0]['resteAFacturer'], $finance['projets'][0]['avance']]);
        self::assertNotNull($finance['cible']);
    }

    public function testCA6LeChefDeProjetEstRefuseEnProblemeRfc9457(): void
    {
        $this->ouvrirSession('camille-cp');

        $this->client->request('GET', '/api/v1/bu/finance', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(403);
        self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
    }

    public function testSansSessionRepond401(): void
    {
        $this->client->request('GET', '/api/v1/bu/finance', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
    }

    public function testUnParametreHorsDesListesFermeesEstRefuseEnProblemeRfc9457(): void
    {
        $this->ouvrirSession('dominique-dp');

        foreach (['?periode=siecle', '?client=pas-un-identifiant', '?type=tma', "?chefProjet=x'y"] as $requete) {
            $this->client->request('GET', '/api/v1/bu/finance' . $requete, server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertResponseStatusCodeSame(422, $requete);
            self::assertStringContainsString('application/problem+json', (string) $this->client->getResponse()->headers->get('content-type'));
        }
    }

    /** Un projet de 100 000 € sur 200 jours, 20 jours produits le premier lundi du mois dernier (10 000 €), coût 6 000 €, 12 000 € facturés ce même jour. */
    private function peuplerLeMoisDernier(): void
    {
        $this->base->definirCoutProfil('dev', '300');
        $this->projet = $this->base->creerProjet(montantContrat: '100000', coutPrevu: '60000', achats: '1000');
        $lot = $this->base->creerLot($this->projet, '200');
        $lundi = (new \DateTimeImmutable($this->moisDernier . '-01'))->modify('first monday of this month')->format('Y-m-d');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $this->projet, $lot, $lundi, '20');
        $this->base->ajouterEcheance($this->projet, 'Jalon 1', $lundi, '12000', 'facturee', $lundi);
        self::getContainer()->get(Connection::class)->insert('fait_quotidien_projet', ['projet_id' => $this->projet, 'jour' => $lundi, 'consomme_jours' => '20', 'raf_jours' => '180', 'statut_calcule' => 'complet']);
    }

    /** @return Finance */
    private function finance(string $requete = ''): array
    {
        $this->client->request('GET', '/api/v1/bu/finance' . $requete, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        /** @var Finance */
        return $donnees;
    }

    private function ouvrirSession(string $profil): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        self::assertResponseStatusCodeSame(201);
    }
}
