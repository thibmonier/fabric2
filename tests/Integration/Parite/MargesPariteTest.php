<?php

declare(strict_types=1);

namespace App\Tests\Integration\Parite;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// API-01 / US-008 : la fiche et l'API disent la même chose des marges, masquage compris, pour chaque profil.
/**
 * @phpstan-type Marge array{pourcentage: ?string, statut: string, raison: ?string, formule: string, termes: array<string, ?string>}
 * @phpstan-type Ecart array{points: ?string, statut: string, libelle: string}
 * @phpstan-type Marges array{vendue: Marge, aTerminaison: Marge, ecart: Ecart} */
final class MargesPariteTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private CasMarges $cas;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->cas = new CasMarges(new BaseProjets(self::getContainer()->get(Connection::class)));
    }

    /** @return iterable<string, array{string, string}> */
    public static function cas(): iterable
    {
        foreach (['camille-cp', 'dominique-dp'] as $profil) {
            yield $profil . ' : 6 personnes' => [$profil, 'six'];
            yield $profil . ' : 2 personnes' => [$profil, 'deux'];
            yield $profil . ' : sans montant' => [$profil, 'sans_montant'];
            yield $profil . ' : écart rouge' => [$profil, 'rouge'];
        }
    }

    #[DataProvider('cas')]
    public function testLEcranEtLApiAffichentLesMemesMarges(string $profil, string $cas): void
    {
        [$projet] = match ($cas) {
            'six' => $this->cas->avecPersonnes(6),
            'deux' => $this->cas->avecPersonnes(2),
            'sans_montant' => $this->cas->avecPersonnes(6, montant: null),
            'rouge' => $this->cas->avecPersonnes(6, coutPrevu: '40000', achats: '30000'),
            default => throw new \LogicException($cas),
        };
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet);
        $page = $this->client->getCrawler();
        $this->client->request('GET', '/api/v1/projets/' . $projet . '/indicateurs', server: ['HTTP_ACCEPT' => 'application/json']);
        /** @var array{marges: Marges} $api */
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        $ecranMasque = 'masque' === $api['marges']['aTerminaison']['statut'];
        foreach (['vendue' => 'marge-vendue', 'aTerminaison' => 'marge-a-terminaison'] as $cle => $nom) {
            $marge = $api['marges'][$cle];
            $indicateur = $page->filter('[data-indicateur=' . $nom . ']');
            self::assertSame($marge['statut'], $indicateur->attr('data-statut'), $nom . ' : statut');
            self::assertSame($this->affiche($marge), preg_replace('/\s+/u', ' ', trim($indicateur->text())), $nom . ' : valeur');
            $detail = $page->filter('details[data-detail=' . $nom . ']');
            self::assertSame($marge['formule'], $detail->filter('[data-formule]')->text(), $nom . ' : formule');
            foreach ($marge['termes'] as $terme => $valeur) {
                // Fiche masquée (US-032 CA-3) : aucun euro à l'écran, y compris dans le détail de la marge vendue (l'API, elle, les garde).
                $attendu = null === $valeur ? ('masque' === $marge['statut'] ? 'masqué' : 'non renseigné') : ($ecranMasque ? 'masqué' : number_format((float) $valeur, 2, ',', ' ') . ' €');
                self::assertSame($attendu, preg_replace('/\s+/u', ' ', trim($detail->filter('[data-terme=' . $terme . ']')->text())), $nom . ' : terme ' . $terme);
            }
        }
        $ecart = $api['marges']['ecart'];
        $affiche = $page->filter('[data-indicateur=ecart-marge]');
        self::assertSame($ecart['statut'], $affiche->attr('data-statut'));
        self::assertStringContainsString((string) $ecart['libelle'], (string) preg_replace('/\s+/u', ' ', $affiche->text()));
        if (null !== $ecart['points']) {
            self::assertStringContainsString(str_replace('-', '−', number_format((float) $ecart['points'], 1, ',', ' ')) . ' points', (string) preg_replace('/\s+/u', ' ', $affiche->text()));
        }
    }

    /** @param Marge $marge */
    private function affiche(array $marge): string
    {
        return match ($marge['statut']) {
            'calcule' => number_format((float) $marge['pourcentage'], 1, ',', ' ') . ' %',
            'masque' => (string) $marge['raison'],
            default => 'non calculable',
        };
    }
}
