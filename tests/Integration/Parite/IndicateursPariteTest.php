<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// API-01 : la fiche projet et GET /api/v1/projets/{id}/indicateurs affichent les mêmes valeurs, la même formule et les mêmes termes.
final class IndicateursPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private const array UNITES = ['consomme' => 'j', 'reste_a_faire' => 'j', 'atterrissage' => 'j', 'budget_revise' => 'j'];

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
    }

    /** @return iterable<string, array{string}> */
    public static function cas(): iterable
    {
        yield 'complet' => ['complet'];
        yield 'reste à faire non saisi' => ['sans_raf'];
        yield 'sans temps' => ['vide'];
        yield 'en avance' => ['avance'];
    }

    #[DataProvider('cas')]
    public function testLEcranEtLApiAffichentLesMemesIndicateurs(string $cas): void
    {
        $projet = $this->projet($cas);

        $this->client->request('GET', '/projets/' . $projet);
        $crawler = $this->client->getCrawler();
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var array<string, array<string, mixed>> $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        foreach (['atterrissage', 'derive', 'avancement'] as $nom) {
            $detail = $crawler->filter('details[data-detail=' . $nom . ']');
            self::assertSame($api[$nom]['formule'], $detail->filter('[data-formule]')->text(), $nom . ' : formule');
            $termes = $detail->filter('[data-terme]')->each(static fn($terme): array => [(string) $terme->attr('data-terme'), $terme->text()]);
            $attendus = [];
            foreach ((array) $api[$nom]['termes'] as $cle => $valeur) {
                $attendus[] = [(string) $cle, $this->affiche($valeur, $cle)];
            }
            self::assertSame($attendus, $termes, $nom . ' : termes');
        }
        // L'écran arrondit les jours à l'entier (US-040) ; l'API et le détail des formules gardent leurs deux décimales.
        self::assertSame($this->entier($api['atterrissage']['jours'], 'non calculé', true), $this->texte($crawler, 'atterrissage'));
        self::assertSame($this->entier($api['derive']['jours'], 'non calculée', true), $this->texte($crawler, 'derive'));
        self::assertSame($this->entier($api['consomme']['jours'], 'non renseigné', false), $this->texte($crawler, 'consomme'));
        self::assertSame($this->entier($api['resteAFaire']['jours'], 'non saisi', false), $this->texte($crawler, 'reste-a-faire'));
    }

    // US-040 CA-3 et CA-4 : « Facturé » de l'écran et de l'API disent la même chose, masqué comme la marge.
    public function testLEcranEtLApiDonnentLeMemeFactureEtLaMemePartDuContrat(): void
    {
        [$projet] = $this->valorise(6);
        $this->base->ajouterEcheance($projet, 'Commande', '2026-10-15', '20000.00', 'encaissee', '2026-10-15');
        $this->base->ajouterEcheance($projet, 'Avancement', '2026-12-14', '30000.00', 'facturee', '2026-12-14');
        $this->base->ajouterEcheance($projet, 'Solde', '2027-03-12', '50000.00', 'prevue');

        $this->client->request('GET', '/projets/' . $projet);
        $ecran = $this->client->getCrawler();
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var array{facture: array{euros: ?string, partContrat: ?string, raison: ?string}} $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertSame('50000.00', $api['facture']['euros']);
        self::assertSame('50.00', $api['facture']['partContrat']);
        self::assertNull($api['facture']['raison']);
        self::assertSame('50 000 €', $this->normaliser($this->texte($ecran, 'facture')));
        self::assertSame('50 % du contrat de 100 000 €', $this->normaliser($this->texte($ecran, 'facture-part-contrat')));
    }

    public function testMasqueeLApiNeDonneNiMontantNiPart(): void
    {
        [$projet] = $this->valorise(2);
        $this->base->ajouterEcheance($projet, 'Commande', '2026-10-15', '20000.00', 'encaissee', '2026-10-15');

        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var array{facture: array{euros: ?string, partContrat: ?string, raison: ?string}} $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        self::assertNull($api['facture']['euros']);
        self::assertNull($api['facture']['partContrat']);
        self::assertNotNull($api['facture']['raison']);
    }

    /** @return array{string, string} */
    private function valorise(int $personnes): array
    {
        $this->base->definirCoutProfil('dev', '400');

        return $this->base->creerProjetValorise('camille-cp', array_fill(0, $personnes, 'dev'), '100000', '70000', '10000');
    }

    private function projet(string $cas): string
    {
        $projet = $this->base->creerProjet(budgetJoursRevise: 'vide' === $cas ? null : '135');
        if ('vide' === $cas) {
            return $projet;
        }
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', 'avance' === $cas ? '50' : '98');
        if ('sans_raf' !== $cas) {
            $this->base->ajouterResteAFaire($lot, 'avance' === $cas ? '20' : '44.5');
        }

        return $projet;
    }

    private function affiche(mixed $valeur, string $terme, string $absent = ''): string
    {
        if (!\is_string($valeur)) {
            return match ($terme) {
                'reste_a_faire' => 'non saisi',
                'budget_revise' => 'non défini',
                'consomme' => 'non renseigné',
                default => '' === $absent ? 'non calculé' : $absent,
            };
        }

        return number_format((float) $valeur, 2, ',', ' ') . ' ' . (self::UNITES[$terme] ?? 'j');
    }

    private function entier(mixed $valeur, string $absent, bool $unite): string
    {
        return \is_string($valeur) ? str_replace('-', '−', number_format(round((float) $valeur), 0, ',', ' ')) . ($unite ? ' j' : '') : $absent;
    }

    private function normaliser(string $texte): string
    {
        return str_replace(["\u{A0}", "\u{202F}"], ' ', $texte);
    }

    private function texte(\Symfony\Component\DomCrawler\Crawler $crawler, string $nom): string
    {
        return $this->normaliser(trim($crawler->filter('[data-indicateur=' . $nom . ']')->text()));
    }
}
