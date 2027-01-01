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

// US-020 (CA-3, CA-4, CA-5) : détail d'un chiffre de la BU, /bu/chiffres/{indicateur} (maquette chiffre-bu-detail) ; mêmes handler et droit que l'API.
final class ChiffreBuEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private string $mois;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
        $this->mois = (HorlogeFigee::relatif('first day of last month'))->format('Y-m');
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $base->definirCoutProfil('dev', '300');
        $projet = $base->creerProjet(montantContrat: '100000');
        $lot = $base->creerLot($projet, '200');
        $lundi = (new \DateTimeImmutable($this->mois . '-01'))->modify('first monday of this month')->format('Y-m-d');
        $base->ajouterTempsDe($base->creerCollaborateur('dev'), $projet, $lot, $lundi, '10');
        $base->ajouterTempsDe($base->creerCollaborateur('dev'), $projet, $lot, $lundi, '10');
    }

    public function testCA3LeDetailDuTaceDonneLaValeurLaCibleLaTendanceLaFormuleEtLeCalcul(): void
    {
        $this->ouvrir('dominique-dp', 'tace');

        self::assertSame('TACE', $this->texte('h1'));
        self::assertStringContainsString('%', $this->texte('[data-chiffre-valeur]'));
        self::assertStringContainsString('Sous la cible de 85 %', $this->texte('[data-chiffre-niveau]'));
        self::assertStringContainsString('jours facturables', $this->texte('[data-formule]'));
        self::assertSame(6, $this->client->getCrawler()->filter('[data-tendance] tbody tr')->count(), 'Un tableau de données de six mois, lisible sans JavaScript.');
        $operandes = $this->client->getCrawler()->filter('[data-operande]')->each(static fn($n): string => trim((string) preg_replace('/\s+/u', ' ', $n->text())));
        self::assertCount(2, $operandes);
        self::assertStringContainsString('Jours facturés', $operandes[0]);
        self::assertStringContainsString('20', $operandes[0]);
        self::assertSame(1, $this->client->getCrawler()->filter('a[href="/accueil"]')->reduce(static fn($n): bool => str_contains($n->text(), 'Retour à l'))->count());
    }

    public function testLeDetailDuTaceExpliqueSesJoursDisponiblesEnPhraseLisible(): void
    {
        $this->ouvrir('dominique-dp', 'tace');

        self::assertStringContainsString('Effectif × jours ouvrés écoulés, moins les congés (source Float)', $this->texte('[data-calcul-precision]'));
    }

    public function testLeDetailDitSesSourcesParLeurNomAvecLaMentionDeFraicheur(): void
    {
        $this->ouvrir('dominique-dp', 'tace');

        $sources = $this->texte('[data-fraicheur]');
        self::assertStringContainsString('Everwin', $sources);
        self::assertStringContainsString('Float', $sources);
    }

    public function testLeDetailDuCaProduitDitSaFourchetteDeCible(): void
    {
        $this->ouvrir('dominique-dp', 'ca_produit');

        self::assertStringContainsString('Sous la cible de 240 à 320 k€', $this->texte('[data-chiffre-niveau]'));
    }

    public function testCA5UnChiffreSansDonneeEstNonDisponibleAvecSaFraicheur(): void
    {
        $this->ouvrir('dominique-dp', 'carnet');

        self::assertStringContainsString('Non disponible', $this->texte('[data-chiffre-valeur]'));
    }

    public function testLesCoutsSontMasquesALAdministrateur(): void
    {
        $this->ouvrir('admin', 'marge');

        self::assertStringContainsString('Masqué', $this->texte('[data-chiffre-valeur]'));
        self::assertSame(0, $this->client->getCrawler()->filter('[data-operande]')->count());
    }

    public function testUnIndicateurInconnuDonne404(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'dominique-dp']);

        $this->client->request('GET', '/bu/chiffres/inconnu');

        self::assertResponseStatusCodeSame(404);
    }

    public function testCA4LeChefDeProjetEstRefuse(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $this->client->request('GET', '/bu/chiffres/tace');

        self::assertResponseStatusCodeSame(403);
    }

    private function ouvrir(string $profil, string $indicateur): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/bu/chiffres/' . $indicateur . '?mois=' . $this->mois);
        self::assertResponseIsSuccessful();
    }

    private function texte(string $selecteur): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $this->client->getCrawler()->filter($selecteur)->first()->text()));
    }
}
