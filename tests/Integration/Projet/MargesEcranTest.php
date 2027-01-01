<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-008 : marges de la fiche projet (CA-1 à CA-5 à l'écran) : formule et termes, libellés de statut, masquage avant le gabarit.
final class MargesEcranTest extends WebTestCase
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

    public function testLeDirecteurVoitLesDeuxMargesEtOuvreLeDetailDeLaFormule(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->ouvrir('dominique-dp', $projet);

        self::assertSame('30,0 %', $this->indicateur('marge-vendue'));
        self::assertSame('58,0 %', $this->indicateur('marge-a-terminaison'));
        $detail = $this->client->getCrawler()->filter('details[data-detail=marge-a-terminaison]');
        self::assertCount(1, $detail);
        self::assertStringContainsString('Détail de la marge à terminaison', $detail->filter('summary')->text());
        self::assertSame('(montant_contrat - cout_consomme - cout_reste_a_faire - achats) / montant_contrat', $detail->filter('[data-formule]')->text());
        self::assertSame('100 000,00 €', $detail->filter('[data-terme=montant_contrat]')->text());
        self::assertSame('24 000,00 €', $detail->filter('[data-terme=cout_consomme]')->text());
        self::assertSame('8 000,00 €', $detail->filter('[data-terme=cout_reste_a_faire]')->text());
        self::assertSame('10 000,00 €', $detail->filter('[data-terme=achats]')->text());
        $vendue = $this->client->getCrawler()->filter('details[data-detail=marge-vendue]');
        self::assertSame('(montant_contrat - cout_prevu) / montant_contrat', $vendue->filter('[data-formule]')->text());
        self::assertSame('70 000,00 €', $vendue->filter('[data-terme=cout_prevu]')->text());
    }

    public function testLeChefDeProjetVoitLesDeuxMargesSurSixPersonnesSansAucunCoutParPersonne(): void
    {
        [$projet] = $this->cas->avecPersonnes(6);
        $this->ouvrir('camille-cp', $projet);

        self::assertSame('30,0 %', $this->indicateur('marge-vendue'));
        self::assertSame('58,0 %', $this->indicateur('marge-a-terminaison'));
        $page = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString('COL-', $page);
        self::assertStringNotContainsString('400,00', $page);
    }

    public function testSurDeuxPersonnesLeChefDeProjetVoitLaRaisonDuMasquageEtAucuneValeur(): void
    {
        [$projet] = $this->cas->avecPersonnes(2);
        $this->ouvrir('camille-cp', $projet);

        $raison = 'Masqué : moins de 3 personnes dans le consommé, le coût révélerait celui d\'une personne.';
        self::assertSame($raison, $this->indicateur('marge-a-terminaison'));
        self::assertSame('masque', $this->client->getCrawler()->filter('[data-indicateur=marge-a-terminaison]')->attr('data-statut'));
        self::assertStringContainsString($raison, $this->indicateur('ecart-marge'));
        self::assertSame('30,0 %', $this->indicateur('marge-vendue'));
        $detail = $this->client->getCrawler()->filter('details[data-detail=marge-a-terminaison]');
        self::assertSame('masqué', $detail->filter('[data-terme=cout_consomme]')->text());
        $page = (string) $this->client->getResponse()->getContent();
        foreach (['8 000,00', '74,00', '8000'] as $secret) {
            self::assertStringNotContainsString($secret, $page, 'Le secret ne doit pas figurer dans le HTML, même caché.');
        }
    }

    public function testUnEcartRougeEstDitEnToutesLettresEtPasSeulementEnCouleur(): void
    {
        [$projet] = $this->cas->avecPersonnes(6, coutPrevu: '40000', achats: '30000');
        $this->ouvrir('camille-cp', $projet);

        $ecart = $this->client->getCrawler()->filter('[data-indicateur=ecart-marge]');

        self::assertSame('rouge', $ecart->attr('data-statut'));
        self::assertStringContainsString('22,0 points', $ecart->text());
        self::assertStringNotContainsString('points :', $ecart->text(), 'Pas de deux-points orphelin devant le statut.');
        self::assertStringContainsString('Rouge : la marge à terminaison est trop sous la marge vendue', $ecart->text());
    }

    public function testSansMontantDeContratLesMargesSontNonCalculablesSansErreur(): void
    {
        [$projet] = $this->cas->avecPersonnes(6, montant: null);
        $this->ouvrir('camille-cp', $projet);

        self::assertSame('non calculable', $this->indicateur('marge-vendue'));
        self::assertSame('non calculable', $this->indicateur('marge-a-terminaison'));
        self::assertSame('non_calculable', $this->client->getCrawler()->filter('[data-indicateur=marge-vendue]')->attr('data-statut'));
    }

    private function indicateur(string $nom): string
    {
        return trim(preg_replace('/\s+/u', ' ', $this->client->getCrawler()->filter('[data-indicateur=' . $nom . ']')->text()) ?? '');
    }

    private function ouvrir(string $profil, string $projet): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet);
        self::assertResponseIsSuccessful();
    }
}
