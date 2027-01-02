<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-063 CA-6 : le graphique, le tableau et GET /api/v1/projets/{id}/staffing (confrontationParProfil) portent les mêmes jours par profil et le même total.
final class ConfrontationParProfilPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    public function testLeGraphiqueLeTableauEtLApiDisentLaMemeChose(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $projet = $base->creerProjet('camille-cp');
        $back = $base->creerCollaborateur('dev_back');
        $lundi = static fn(int $n): string => HorlogeFigee::relatif('monday this week')->modify(\sprintf('+%d weeks', $n))->format('Y-m-d');
        $base->ajouterAffectation($projet, $back, $lundi(0), '40');
        $base->ajouterAffectation($projet, $back, $lundi(1), '10', 'provisoire');
        $base->ajouterAffectation($projet, $base->creerCollaborateur('qa'), $lundi(0), '14');
        $base->ajouterResteAFaire($base->creerLot($projet, '100', 'Développement'), '62', profilCode: 'dev_back');
        $base->ajouterResteAFaire($base->creerLot($projet, '30', 'Recette'), '28');
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/staffing', server: ['HTTP_ACCEPT' => 'application/json']);
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $this->client->request('GET', '/projets/' . $projet . '/staffing');
        $page = $this->client->getCrawler();

        self::assertIsArray($api);
        /** @var array{profils: list<array<string, mixed>>, nonVentile: string, total: array<string, mixed>} $confrontation */
        $confrontation = $api['confrontationParProfil'];
        $jours = static fn(mixed $v): string => \is_scalar($v) ? \App\Projet\Presentation\Web\JoursExtension::afficher((string) $v) : '';
        foreach ($confrontation['profils'] as $ligne) {
            $rang = $page->filter('tr[data-profil="' . (\is_string($ligne['profil'] ?? null) ? $ligne['profil'] : '') . '"]');
            self::assertSame([$jours($ligne['resteAFaire'] ?? null), $jours($ligne['ferme']), $jours($ligne['provisoire']), $jours($ligne['ecartAvecProvisoire'] ?? null)], [$rang->attr('data-reste'), $rang->attr('data-ferme'), $rang->attr('data-provisoire'), $rang->attr('data-ecart-provisoire')], (\is_string($ligne['profil'] ?? null) ? $ligne['profil'] : ''));
        }
        $total = $page->filter('tr[data-total]');
        self::assertSame([$jours($confrontation['total']['resteAFaire']), $jours($confrontation['total']['ferme']), $jours($confrontation['total']['provisoire'])], [$total->attr('data-reste'), $total->attr('data-ferme'), $total->attr('data-provisoire')]);
        self::assertSame($jours($confrontation['nonVentile']), $page->filter('tr[data-non-ventile]')->attr('data-reste'));
        $options = json_decode((string) $page->filter('[data-confrontation-graphique] [data-controller=graphique]')->attr('data-graphique-options-value'), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($options);
        /** @var list<array{valeurs: list<float|int>}> $series */
        $series = $options['series'];
        $ferme = array_map(static fn(array $l): string => $jours($l['ferme']), $confrontation['profils']);
        self::assertSame($ferme, array_map(static fn(float|int $v): string => $jours((string) $v), $series[0]['valeurs']));
    }
}
