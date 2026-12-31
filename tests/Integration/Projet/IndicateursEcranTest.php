<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-006 : bloc Indicateurs de la fiche projet (/projets/{id}) et détail des formules, mêmes droits que l'API.
final class IndicateursEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
    }

    public function testLaFicheAfficheLesIndicateursEnJoursEtEnEuros(): void
    {
        $projet = $this->projetDe98JoursEt44Virgule5();
        $this->ouvrir('camille-cp', $projet);

        self::assertSame('135', $this->indicateur('vendu-jours'));
        // Moins de 3 personnes dans le consommé : la marge est masquée, donc aucun euro à l'écran (US-032 CA-3).
        self::assertCount(0, $this->client->getCrawler()->filter('[data-indicateur=vendu-euros]'));
        self::assertSame('98', $this->indicateur('consomme'));
        self::assertSame('45', $this->indicateur('reste-a-faire'));
        self::assertSame("143\u{A0}j", $this->indicateur('atterrissage'));
        self::assertSame("8\u{A0}j", $this->indicateur('derive'));
        self::assertSame("+5,6\u{A0}%", $this->indicateur('derive-pourcentage'));
        self::assertSame("69\u{A0}%", $this->indicateur('avancement'));
    }

    public function testLaSanteNonCalculeeEstUneSmallePastilleNeutreDeLEnTete(): void
    {
        $this->ouvrir('camille-cp', $this->projetDe98JoursEt44Virgule5());

        $pastille = $this->client->getCrawler()->filter('.titre-page__badge .badge--neutre');
        self::assertCount(1, $pastille);
        self::assertStringContainsString('Santé non calculée', $pastille->text());
    }

    public function testLaMetaDeLaFicheDonneLeNomDuChefDeProjetEtPasSonCode(): void
    {
        $this->ouvrir('camille-cp', $this->projetDe98JoursEt44Virgule5());

        $meta = $this->client->getCrawler()->filter('.titre-page__sous-titre')->text();
        self::assertStringContainsString('Camille', $meta);
        self::assertStringNotContainsString('camille-cp', $meta);
    }

    public function testLeDetailDeLAtterrissageAfficheLaFormuleEtSesTermes(): void
    {
        $projet = $this->projetDe98JoursEt44Virgule5();
        $this->ouvrir('camille-cp', $projet);

        $detail = $this->client->getCrawler()->filter('details[data-detail=atterrissage]');

        self::assertCount(1, $detail);
        self::assertStringContainsString('Détail de l\'atterrissage', $detail->filter('summary')->text());
        self::assertSame('consomme + reste_a_faire', $detail->filter('[data-formule]')->text());
        self::assertSame('98,00 j', $detail->filter('[data-terme=consomme]')->text());
        self::assertSame('44,50 j', $detail->filter('[data-terme=reste_a_faire]')->text());
    }

    public function testSansResteAFaireSaisiLEcranLeDitSansValeurTrompeuse(): void
    {
        $projet = $this->base->creerProjet(budgetJoursRevise: '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');
        $this->ouvrir('camille-cp', $projet);

        self::assertSame('non saisi', $this->indicateur('reste-a-faire'));
        self::assertSame('non calculé', $this->indicateur('atterrissage'));
        self::assertSame('non calculée', $this->indicateur('derive'));
        self::assertSame('non calculé', $this->indicateur('avancement'));
        self::assertSame('98', $this->indicateur('consomme'));
        self::assertSame('non saisi', $this->client->getCrawler()->filter('details[data-detail=atterrissage] [data-terme=reste_a_faire]')->text());
    }

    public function testUnProjetSansTempsAfficheUnConsommeNulSansErreur(): void
    {
        $projet = $this->base->creerProjet();
        $this->ouvrir('camille-cp', $projet);

        self::assertResponseIsSuccessful();
        self::assertSame('0', $this->indicateur('consomme'));
        self::assertCount(0, $this->client->getCrawler()->filter('[data-indicateur=vendu-euros]'));
    }

    /** US-040 : la dérive est un badge à côté de l'atterrissage (forme, texte et couleur), jamais une ligne de texte. */
    #[DataProvider('derivesParNiveau')]
    public function testLaDeriveDeLAtterrissageEstUnBadgeSelonSonNiveau(string $resteAFaire, string $classe, string $texte): void
    {
        $projet = $this->base->creerProjet('camille-cp', '94500', '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');
        $this->base->ajouterResteAFaire($lot, $resteAFaire);
        $this->ouvrir('camille-cp', $projet);

        $carte = $this->client->getCrawler()->filter('.kpi')->first();
        $badge = $carte->filter('.kpi__ligne .badge');
        self::assertCount(1, $badge);
        self::assertStringContainsString($classe, (string) $badge->attr('class'));
        self::assertSame($texte, trim((string) $badge->filter('[data-indicateur=derive-pourcentage]')->text()));
        self::assertStringNotContainsString('%', $carte->filter('.kpi__note')->text(), 'Plus de pourcentage de dérive dans la note : il est dans le badge.');
        self::assertCount(1, $carte->filter('.kpi__note .sr-only [data-indicateur=derive]'), 'La dérive en jours reste dite aux lecteurs d\'écran.');
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function derivesParNiveau(): iterable
    {
        yield 'à surveiller dès 5 %' => ['44.5', 'badge--a-surveiller', "+5,6\u{A0}%"];
        yield 'critique dès 10 %' => ['60', 'badge--critique', "+17,0\u{A0}%"];
        yield 'sous contrôle sous le budget' => ['30', 'badge--sous-controle', "−5,2\u{A0}%"];
    }

    public function testLeChefDeProjetEstRefuseSurLeProjetDUnAutre(): void
    {
        $autre = $this->base->creerProjet('alex-cp');
        $this->ouvrir('camille-cp', $autre);

        self::assertResponseStatusCodeSame(403);
    }

    public function testLeDirecteurVoitLesIndicateursDeTousLesProjets(): void
    {
        $projet = $this->projetDe98JoursEt44Virgule5('alex-cp');
        $this->ouvrir('dominique-dp', $projet);

        self::assertSame("143\u{A0}j", $this->indicateur('atterrissage'));
    }

    private function projetDe98JoursEt44Virgule5(string $chef = 'camille-cp'): string
    {
        $projet = $this->base->creerProjet($chef, '94500', '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');
        $this->base->ajouterResteAFaire($lot, '44.5');

        return $projet;
    }

    private function ouvrir(string $profil, string $projet): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet);
    }

    private function indicateur(string $nom): string
    {
        return trim($this->client->getCrawler()->filter('[data-indicateur=' . $nom . ']')->text());
    }
}
