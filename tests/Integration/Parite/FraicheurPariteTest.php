<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\HorlogeFigee;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-023 CA-3 : la mention de l'écran et GET /api/v1/sources/fraicheur lisent le même port, donc les mêmes dates.
final class FraicheurPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    public function testLEcranEtLApiDisentLesMemesDates(): void
    {
        $client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $connexion = self::getContainer()->get(Connection::class);
        foreach (['csv_everwin' => 'Export CSV Everwin', 'float_api' => 'API Float'] as $code => $libelle) {
            if (false === $connexion->fetchOne('SELECT id FROM source WHERE code = ?', [$code])) {
                $connexion->insert('source', ['id' => Uuid::v7()->toRfc4122(), 'code' => $code, 'libelle' => $libelle]);
            }
        }
        $imports = self::getContainer()->get(ImportRepository::class);
        foreach (['csv_everwin' => '-1 hour', 'float_api' => '-5 days'] as $code => $quand) {
            $date = HorlogeFigee::relatif($quand);
            $import = Import::recevoir($imports->prochaineIdentite(), self::getContainer()->get(SourceRepository::class)->parCode($code) ?? throw new \LogicException($code), TypeObjet::Affectations, $date);
            $import->valider();
            $import->appliquer(1, $date);
            $imports->enregistrer($import);
        }
        $client->jsonRequest('POST', '/api/v1/session', ['profil' => 'dominique-dp']);

        $client->request('GET', '/api/v1/sources/fraicheur');
        /** @var list<array{code: string, derniereImportLe: ?string, ancienne: bool}> $api */
        $api = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        $client->request('GET', '/accueil');
        $mention = trim((string) preg_replace('/\s+/u', ' ', $client->getCrawler()->filter('[data-fraicheur]')->first()->text()));

        foreach (['csv_everwin' => 'Everwin', 'float_api' => 'Float'] as $code => $libelle) {
            $ligne = array_values(array_filter($api, static fn(array $l): bool => $l['code'] === $code))[0];
            $attendu = (new \DateTimeImmutable((string) $ligne['derniereImportLe']))->setTimezone(new \DateTimeZone('Europe/Paris'))->format('d/m H:i');
            self::assertStringContainsString($libelle . ' : ' . $attendu, $mention);
        }
        self::assertStringContainsString('ancienne (5 jours)', $mention);
    }
}
