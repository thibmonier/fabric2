<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\CompteurRequetes;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-020 : un seul handler et un seul droit ; les tuiles de l'accueil disent ce que dit GET /api/v1/bu/chiffres, et l'accueil tient son budget (US-020, TASK-280).
final class ChiffresBuPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const int REQUETES_MAX = 15;
    private const float SECONDES_MAX = 2.0;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $base->definirCoutProfil('dev', '300');
        $projet = $base->creerProjet(montantContrat: '100000');
        $lot = $base->creerLot($projet, '200');
        // Le premier jour ouvré du mois en cours : il n'est écoulé que si le mois a commencé, sinon le chiffre reste « non disponible » des deux côtés.
        $jour = (HorlogeFigee::relatif('first day of this month'))->modify('first weekday')->format('Y-m-d');
        $base->ajouterTempsDe($base->creerCollaborateur('dev'), $projet, $lot, $jour, '1');
    }

    public function testLesTuilesDisentCeQueDitLApi(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'dominique-dp']);
        $this->client->request('GET', '/api/v1/bu/chiffres');
        /** @var array{chiffres: list<array{code: string, valeur: ?string, unite: string}>} $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $this->client->request('GET', '/accueil');

        self::assertCount(8, $api['chiffres']);
        foreach ($api['chiffres'] as $chiffre) {
            $tuile = trim((string) preg_replace('/\s+/u', ' ', $this->client->getCrawler()->filter('[data-chiffre-bu-tuile="' . $chiffre['code'] . '"]')->text()));
            if (null === $chiffre['valeur']) {
                self::assertStringContainsString('Non disponible', $tuile, $chiffre['code']);

                continue;
            }
            self::assertStringContainsString(self::attendu($chiffre), $tuile, $chiffre['code']);
        }
    }

    public function testLeChefDeProjetEstRefuseALApiEtNeVoitPasLeBlocALEcran(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->client->request('GET', '/api/v1/bu/chiffres');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/accueil');

        self::assertSelectorNotExists('[data-chiffres-bu]');
    }

    public function testLAccueilDuDirecteurTientSonBudgetDeRequetesEtDeTemps(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'dominique-dp']);
        $this->client->request('GET', '/accueil'); // chauffe le cache de conteneur et de Twig
        $compteur = self::getContainer()->get(CompteurRequetes::class);
        \assert($compteur instanceof CompteurRequetes);
        $compteur->remettreAZero();

        $debut = hrtime(true);
        $this->client->request('GET', '/accueil');
        $secondes = (hrtime(true) - $debut) / 1e9;

        self::assertResponseIsSuccessful();
        self::assertLessThanOrEqual(self::REQUETES_MAX, $compteur->nombre(), 'Requêtes SQL de l\'accueil du directeur.');
        self::assertLessThan(self::SECONDES_MAX, $secondes, 'Temps de l\'accueil du directeur.');
    }

    /** @param array{code: string, valeur: ?string, unite: string} $chiffre */
    private static function attendu(array $chiffre): string
    {
        $x = (float) $chiffre['valeur'];

        return match (true) {
            'pct' === $chiffre['unite'] => number_format($x, 1, ',', ' ') . ' %',
            \in_array($chiffre['code'], ['ca_produit', 'carnet'], true) => number_format($x / 1000, 0, ',', ' ') . ' k€',
            default => number_format($x, 0, ',', ' ') . ' €',
        };
    }
}
