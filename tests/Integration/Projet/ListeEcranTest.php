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

// US-031 : la liste des projets de la maquette (CA-1 à CA-4) : indicateurs de la fiche, tri par dérive, recherche, marge masquée.
final class ListeEcranTest extends WebTestCase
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

    public function testLaListeEstTrieeParDeriveDecroissanteAvecLeClientEnSousLigne(): void
    {
        $ids = $this->quatreProjets();
        $this->ouvrir('camille-cp', '/projets');

        self::assertSame([$ids['plus'], $ids['moins'], $ids['sous'], $ids['sans']], $this->idsAffiches());
        self::assertSame('descending', $this->client->getCrawler()->filter('th[aria-sort]')->attr('aria-sort'));
        self::assertStringContainsString('Dérive', $this->client->getCrawler()->filter('th[aria-sort]')->text());
        self::assertSame(['+10,00 %', '+5,00 %', '−5,00 %', 'non calculable'], $this->cellules('derive'));
        self::assertStringContainsString('Client de test', $this->client->getCrawler()->filter('tbody tr')->first()->filter('th')->text());
    }

    public function testLeChefDeProjetEstAfficheParSonNomMemeSansProfilSimule(): void
    {
        $this->quatreProjets();
        $this->base->creerProjet('marc-inconnu', '1000', '100');
        $this->ouvrir('dominique-dp', '/projets');

        $texte = $this->client->getCrawler()->filter('[data-projet]')->each(static fn($ligne): string => $ligne->text());
        self::assertStringContainsString('Camille', implode(' ', $texte));
        self::assertStringNotContainsString('camille-cp', implode(' ', $texte));
        self::assertStringNotContainsString('marc-inconnu', implode(' ', $texte));
        self::assertStringContainsString('Marc Inconnu', implode(' ', $texte));
    }

    public function testLeTriCroissantGardeLesNonCalculablesALaFin(): void
    {
        $ids = $this->quatreProjets();
        $this->ouvrir('camille-cp', '/projets?tri=derive&ordre=asc');

        self::assertSame([$ids['sous'], $ids['moins'], $ids['plus'], $ids['sans']], $this->idsAffiches());
        self::assertSame('ascending', $this->client->getCrawler()->filter('th[aria-sort]')->attr('aria-sort'));
    }

    public function testLApiRenvoieLesMemesIndicateursDansLeMemeOrdre(): void
    {
        $this->quatreProjets();
        $this->ouvrir('camille-cp', '/projets');
        $ecran = $this->idsAffiches();

        $this->client->request('GET', '/api/v1/projets', server: ['HTTP_ACCEPT' => 'application/json']);
        $api = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);

        /** @var list<array{id: string, indicateurs: array{vendu: string, resteAFaire: ?string, atterrissage: ?string, derive: array{pourcentage: ?string}}}> $api */
        self::assertSame($ecran, array_column($api, 'id'));
        self::assertSame(
            [['100.00', '50.00', '110.00', '10.00'], ['100.00', '55.00', '105.00', '5.00'], ['100.00', '55.00', '95.00', '-5.00'], ['100.00', null, null, null]],
            array_map(static fn(array $projet): array => [$projet['indicateurs']['vendu'], $projet['indicateurs']['resteAFaire'], $projet['indicateurs']['atterrissage'], $projet['indicateurs']['derive']['pourcentage']], $api),
        );
    }

    public function testLaDeriveNonCalculableEstSansCouleur(): void
    {
        $this->quatreProjets();
        $this->ouvrir('camille-cp', '/projets');

        $derives = $this->client->getCrawler()->filter('[data-derive]');
        self::assertSame('non calculable', $derives->last()->text());
        self::assertDoesNotMatchRegularExpression('~derive--(critique|a-surveiller|sous-controle)~', (string) $derives->last()->attr('class'));
        self::assertSame('non_calculable', $derives->last()->attr('data-statut'));
    }

    public function testLesColonnesAffichentLesIndicateursDeLaFiche(): void
    {
        $ids = $this->quatreProjets();
        $this->ouvrir('camille-cp', '/projets');

        $ligne = $this->client->getCrawler()->filter('[data-projet="' . $ids['plus'] . '"]');
        self::assertSame('100 j', $ligne->filter('[data-vendu]')->text());
        self::assertSame('60 j', $ligne->filter('[data-consomme]')->text());
        self::assertSame('50 j', $ligne->filter('[data-reste]')->text());
        self::assertSame('110 j', $ligne->filter('[data-atterrissage]')->text());
        self::assertSame('non saisi', $this->client->getCrawler()->filter('[data-reste]')->last()->text());
    }

    // US-051 CA-3 : la liste lit les jours entiers comme l'accueil ; la valeur exacte reste dans l'API.
    public function testLeResteEtLAtterrissageSontLusEnJoursEntiers(): void
    {
        $projet = $this->projet('100', '20', '17.99');
        $this->ouvrir('camille-cp', '/projets');

        $ligne = $this->client->getCrawler()->filter('[data-projet="' . $projet . '"]');
        self::assertSame('18 j', $ligne->filter('[data-reste]')->text());
        self::assertSame('38 j', $ligne->filter('[data-atterrissage]')->text());
        self::assertStringNotContainsString('37,99', (string) $this->client->getResponse()->getContent());
    }

    public function testLesColonnesSansDonneesSontUnEtatVideJustifie(): void
    {
        $this->quatreProjets();
        $this->ouvrir('camille-cp', '/projets');

        foreach (['sante', 'huit-semaines', 'jalon'] as $colonne) {
            foreach ($this->cellules($colonne) as $texte) {
                self::assertStringContainsString('Non disponible', $texte);
            }
        }
    }

    public function testUneMargeMasqueeMontreLeMotifEtAucunChiffre(): void
    {
        [$projet] = (new CasMarges($this->base))->avecPersonnes(2);
        $this->ouvrir('camille-cp', '/projets');

        $marge = $this->client->getCrawler()->filter('[data-projet="' . $projet . '"] [data-marge]');
        self::assertSame('Masquée', trim($marge->text()));
        self::assertSame('masque', $marge->attr('data-statut'));
        self::assertCount(1, $marge->filter('svg[aria-hidden="true"]'));
        self::assertStringNotContainsString('%', $marge->text());
        self::assertStringNotContainsString('€', $marge->text());
    }

    public function testLeMotifDeMasquageEstDansUneNoteSousLeTableauRelieeAuxMargesMasquees(): void
    {
        [$projet] = (new CasMarges($this->base))->avecPersonnes(2);
        $this->ouvrir('camille-cp', '/projets');

        $note = $this->client->getCrawler()->filter('[data-note-masquage]');
        self::assertCount(1, $note);
        self::assertStringContainsString('moins de 3 personnes', $note->text());
        $marge = $this->client->getCrawler()->filter('[data-projet="' . $projet . '"] [data-marge]');
        self::assertSame($note->attr('id'), $marge->attr('aria-describedby'));
    }

    public function testUneMargeVisibleMontreLaMargeAterminaisonEtLaMargeVendue(): void
    {
        [$projet] = (new CasMarges($this->base))->avecPersonnes(6);
        $this->ouvrir('dominique-dp', '/projets');

        $marge = $this->client->getCrawler()->filter('[data-projet="' . $projet . '"] [data-marge]');
        self::assertStringContainsString('58,00 %', $marge->text());
        self::assertStringContainsString('vendue 30,00', $marge->text());
    }

    public function testLaRechercheFiltreSurLeNomEtLeClient(): void
    {
        $ids = $this->quatreProjets();
        self::getContainer()->get(Connection::class)->update('projet', ['nom' => 'Orion'], ['id' => $ids['sous']]);
        $this->ouvrir('camille-cp', '/projets?q=ORI');

        self::assertSame([$ids['sous']], $this->idsAffiches());
        $this->ouvrir('camille-cp', '/projets?q=client+de+test');
        self::assertCount(4, $this->idsAffiches());
        self::assertContains($ids['plus'], $this->idsAffiches());
    }

    public function testUneRechercheSansResultatLeDitSansTableau(): void
    {
        $this->quatreProjets();
        $this->ouvrir('camille-cp', '/projets?q=zéphyr');

        self::assertSelectorTextContains('[data-recherche-vide]', 'Aucun projet ne correspond à « zéphyr »');
        self::assertSelectorNotExists('[data-projets]');
    }

    public function testLaRechercheAfficheeEstEchappee(): void
    {
        $this->ouvrir('camille-cp', '/projets?q=<script>alert(1)</script>');

        self::assertStringNotContainsString('<script>alert', (string) $this->client->getResponse()->getContent());
        self::assertSelectorExists('[data-recherche-vide]');
    }

    public function testSansProjetLaListeLeDit(): void
    {
        $this->ouvrir('camille-cp', '/projets');

        self::assertSelectorTextContains('main', 'Aucun projet pour le moment.');
        self::assertSelectorNotExists('[data-recherche-vide]');
    }

    /**
     * Dérives : +10 % (plus), +5 % (moins), −5 % (sous), aucune (sans : pas de reste à faire). Créés dans le désordre.
     *
     * @return array{plus: string, moins: string, sous: string, sans: string}
     */
    private function quatreProjets(): array
    {
        $sous = $this->projet('100', '40', '55');
        $plus = $this->projet('100', '60', '50');
        $sans = $this->projet('100', '10', null);
        $moins = $this->projet('100', '50', '55');

        return ['plus' => $plus, 'moins' => $moins, 'sous' => $sous, 'sans' => $sans];
    }

    private function projet(string $vendu, string $consomme, ?string $resteAFaire): string
    {
        $projet = $this->base->creerProjet('camille-cp', '100000', $vendu, '70000');
        $lot = $this->base->creerLot($projet, $vendu);
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', $consomme);
        if (null !== $resteAFaire) {
            $this->base->ajouterResteAFaire($lot, $resteAFaire);
        }

        return $projet;
    }

    private function ouvrir(string $profil, string $chemin): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', $chemin);
        self::assertResponseIsSuccessful();
    }

    /** @return list<string> */
    private function idsAffiches(): array
    {
        return $this->client->getCrawler()->filter('[data-projets] tbody tr')->each(static fn($ligne): string => (string) $ligne->attr('data-projet'));
    }

    /** @return list<string> */
    private function cellules(string $colonne): array
    {
        return $this->client->getCrawler()->filter('[data-' . $colonne . ']')->each(static fn($cellule): string => $cellule->text());
    }
}
