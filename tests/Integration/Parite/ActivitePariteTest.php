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
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-019 / API-01 : la carte de l'accueil et GET /api/v1/bu/activite disent la même chose (mêmes handler et voter), motif d'absence absent des deux.
final class ActivitePariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $base = new BaseProjets(self::getContainer()->get(Connection::class));
        $projet = $base->creerProjet();
        $lundi = static fn(int $n): string => (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('+%d weeks', $n))->format('Y-m-d');
        $personnes = array_map(static fn(int $i): string => $base->creerCollaborateur('dev'), range(1, 9));
        foreach (\array_slice($personnes, 0, 5) as $p) {
            $base->ajouterAffectation($projet, $p, $lundi(1), '5');
        }
        $base->ajouterAffectation($projet, $personnes[5], $lundi(2), '2', 'provisoire');
        $base->ajouterAbsence($personnes[6], $lundi(2), '5');
    }

    public function testLEcranEtLApiDonnentLesMemesEffectifsTauxEtNiveaux(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'dominique-dp']);
        $this->client->request('GET', '/accueil');
        $lignes = $this->client->getCrawler()->filter('[data-activite] tbody tr')->each(static fn(Crawler $l): array => array_map('trim', $l->filter('td')->each(static fn(Crawler $c): string => $c->text())));
        $this->client->request('GET', '/api/v1/bu/activite?semaines=4', server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var array{semaines: list<array{ferme: int, provisoire: int, conges: int, sansMission: int, tauxIntercontrat: ?string, niveau: string}>} $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertCount(4, $lignes);
        foreach ($api['semaines'] as $rang => $s) {
            $taux = null === $s['tauxIntercontrat'] ? 'non calculé' : number_format((float) $s['tauxIntercontrat'], 2, ',', ' ') . ' %';
            self::assertSame([(string) $s['ferme'], (string) $s['provisoire'], (string) $s['conges'], (string) $s['sansMission'], $taux], \array_slice($lignes[$rang], 0, 5), 'Semaine ' . ($rang + 1));
            self::assertSame(['normal' => 'Normal', 'orange' => 'À surveiller', 'rouge' => 'Critique'][$s['niveau']], $lignes[$rang][5]);
        }
    }
}
