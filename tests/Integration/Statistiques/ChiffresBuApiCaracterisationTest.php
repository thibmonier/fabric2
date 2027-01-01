<?php

declare(strict_types=1);

namespace App\Tests\Integration\Statistiques;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

/**
 * US-049 (TASK-319) : filet de la refactorisation OCP, côté API. La réponse entière de GET /api/v1/bu/chiffres (champ par champ, sans rien omettre)
 * est comparée à `caracterisation-api.json`, produit par le code d'avant la refactorisation. Mois clos fixe : le résultat ne dépend pas du jour.
 */
final class ChiffresBuApiCaracterisationTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const string MOIS = '2026-11';

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        UtilisateurFactory::createOne(['code' => 'admin', 'nom' => 'Admin', 'role' => Role::Administrateur]);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function cas(): iterable
    {
        yield 'directeur, mois peuplé' => ['dominique-dp', self::MOIS, 'directeur'];
        yield 'administrateur, coûts masqués' => ['admin', self::MOIS, 'administrateur'];
        yield 'directeur, mois sans donnée' => ['dominique-dp', '2020-01', 'sans_donnee'];
    }

    #[DataProvider('cas')]
    public function testLaReponseDeLApiResteIdentique(string $profil, string $mois, string $cle): void
    {
        $this->peupler();
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/api/v1/bu/chiffres?mois=' . $mois, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $reponse = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $attendu = json_decode((string) file_get_contents(__DIR__ . '/caracterisation-api.json'), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($attendu);

        self::assertSame($attendu[$cle] ?? null, $reponse);
    }

    /** Deux personnes, deux jours de 10 jours le premier lundi et mardi de novembre 2026 : CA 10 000 €, coût 6 000 €, 12 000 € facturés. */
    private function peupler(): void
    {
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $base->definirCoutProfil('dev', '300');
        $projet = $base->creerProjet(montantContrat: '100000');
        $lot = $base->creerLot($projet, '200');
        $lundi = (new \DateTimeImmutable(self::MOIS . '-01'))->modify('first monday of this month');
        $base->ajouterTempsDe($base->creerCollaborateur('dev'), $projet, $lot, $lundi->format('Y-m-d'), '10');
        $base->ajouterTempsDe($base->creerCollaborateur('dev'), $projet, $lot, $lundi->modify('+1 day')->format('Y-m-d'), '10');
        $base->ajouterEcheance($projet, 'Jalon 1', $lundi->format('Y-m-d'), '12000', 'facturee', $lundi->format('Y-m-d'));
    }
}
