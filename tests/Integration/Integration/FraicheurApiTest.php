<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Shared\Application\FraicheurSources;
use App\Tests\Support\HorlogeFigee;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-023 CA-3 : GET /api/v1/sources/fraicheur, toute session ouverte, mêmes dates que le service de l'écran.
final class FraicheurApiTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
    }

    public function testSansSessionLApiRepond401EnProblemJson(): void
    {
        $this->client->request('GET', '/api/v1/sources/fraicheur', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/problem+json');
    }

    public function testToutChefDeProjetVoitLesMemesDatesQueLeService(): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode('float_api') ?? throw new \LogicException('float_api');
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, HorlogeFigee::relatif('-1 hour'));
        $import->valider();
        $import->appliquer(5, HorlogeFigee::relatif('-1 hour'));
        $imports->enregistrer($import);
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $this->client->request('GET', '/api/v1/sources/fraicheur', server: ['HTTP_ACCEPT' => 'application/json']);

        self::assertResponseIsSuccessful();
        $reponse = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($reponse);
        $attendu = [];
        foreach (self::getContainer()->get(FraicheurSources::class)->parSource() as $s) {
            $attendu[$s->code] = [$s->derniereLe?->format(\DATE_ATOM), $s->ancienne];
        }
        $obtenu = [];
        foreach ($reponse as $ligne) {
            self::assertIsArray($ligne);
            self::assertIsString($ligne['code']);
            $obtenu[$ligne['code']] = [$ligne['derniereImportLe'], $ligne['ancienne']];
        }
        self::assertSame($attendu, $obtenu);
        self::assertNotNull($obtenu['float_api'][0]);
        // La source float-people (US-067) est semée aussi : on contrôle la forme de la ligne qui porte un import, pas la première de la liste.
        $avecImport = array_values(array_filter($reponse, static fn(mixed $ligne): bool => \is_array($ligne) && 'float_api' === $ligne['code']));
        self::assertSame(['code', 'libelle', 'derniereImportLe', 'ancienne', 'aucunImport'], array_keys($avecImport[0]));
    }
}
