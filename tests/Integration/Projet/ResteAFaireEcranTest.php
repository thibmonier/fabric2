<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Acces\Infrastructure\Security\UtilisateurSecurise;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-007 : composant SaisieResteAFaire de la fiche projet (CA-1, CA-2, CA-4, CA-5 à l'écran) et parité avec l'API (CA-3).
final class ResteAFaireEcranTest extends WebTestCase
{
    use Factories;
    use InteractsWithLiveComponents;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private Connection $connexion;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $this->connexion = self::getContainer()->get(Connection::class);
        $this->base = new BaseProjets($this->connexion);
    }

    public function testLeChefDeProjetSaisitUnResteAFaireEtVoitLAtterrissageRecalcule(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);

        $this->saisir('12,5', 'Reprise du périmètre');

        self::assertResponseIsSuccessful();
        $ligne = $this->connexion->fetchAssociative('SELECT lot_id, jours, saisi_par, commentaire, saisi_le FROM reste_a_faire');
        self::assertIsArray($ligne);
        self::assertSame([$lot, '12.50', 'camille-cp', 'Reprise du périmètre'], [$ligne['lot_id'], $ligne['jours'], $ligne['saisi_par'], $ligne['commentaire']]);
        $this->ouvrir('camille-cp', $projet);
        self::assertSame('110,50 j', trim($this->client->getCrawler()->filter('[data-indicateur=atterrissage]')->text()));
    }

    public function testLHistoriqueListeLesSaisiesLaPlusRecenteEnPremier(): void
    {
        [$projet] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);
        foreach (['30', '20', '12.5'] as $jours) {
            $this->saisir($jours);
            $this->ouvrir('camille-cp', $projet);
        }

        $valeurs = $this->client->getCrawler()->filter('[data-historique] [data-saisie-jours]')->each(static fn($n): string => trim($n->text()));

        self::assertSame(['12,50 j', '20,00 j', '30,00 j'], $valeurs);
        self::assertStringContainsString('camille-cp', $this->client->getCrawler()->filter('[data-historique] [data-saisie-auteur]')->first()->text());
    }

    public function testUneValeurNegativeOuNonNumeriqueAfficheUnMessageSurLeChampSansRienEnregistrer(): void
    {
        [$projet] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);

        foreach (['-3', 'beaucoup'] as $valeur) {
            $this->saisir($valeur);

            self::assertResponseIsSuccessful();
            $page = $this->client->getCrawler();
            $champ = $page->filter('input[name=jours]');
            self::assertSame('true', $champ->attr('aria-invalid'));
            $erreur = $page->filter('#' . $champ->attr('aria-describedby'));
            self::assertStringContainsString('jours', mb_strtolower($erreur->text()));
            self::assertSame('alert', $erreur->attr('role'));
        }
        self::assertSame(0, $this->base->nombreRestesAFaire());
    }

    public function testLaFicheChargeLeJavaScriptDuComposantSousUnNonceDeLaPolitiqueDeSecurite(): void
    {
        [$projet] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);

        $csp = (string) $this->client->getResponse()->headers->get('Content-Security-Policy');
        self::assertSame(1, preg_match("/script-src 'self' 'nonce-([^']+)'/", $csp, $nonce));
        $importmap = $this->client->getCrawler()->filter('script[type=importmap]');
        self::assertCount(1, $importmap);
        self::assertSame($nonce[1], $importmap->attr('nonce'));
        self::assertStringContainsString('@symfony/ux-live-component', $importmap->text());
        self::assertStringNotContainsString('unsafe-inline', $csp);
    }

    public function testLeChampEtLeBoutonOntUnLibelleEtLeFormulaireEstNavigableAuClavier(): void
    {
        [$projet] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);

        $page = $this->client->getCrawler();

        foreach (['jours', 'commentaire'] as $champ) {
            $id = $page->filter('input[name=' . $champ . ']')->attr('id');
            self::assertCount(1, $page->filter('label[for=' . $id . ']'), 'Libellé du champ ' . $champ);
        }
        self::assertSame('Enregistrer le reste à faire', trim($page->filter('[data-lot] form button[type=submit]')->text()));
    }

    public function testLeComposantRefuseLaSaisieSurUnLotDUnProjetQuiNEstPasCeluiDuChefDeProjet(): void
    {
        [, $lotAutre] = $this->projetDe98Jours('alex-cp');

        try {
            $composant = $this->createLiveComponent('SaisieResteAFaire', ['lotId' => $lotAutre], $this->client)
                ->actingAs(new UtilisateurSecurise(new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet)));
            $composant->set('jours', '5')->call('saisir');
            self::fail('La saisie sur le lot d\'un autre projet doit être refusée.');
        } catch (\Throwable $erreur) {
            // Twig enveloppe l'exception du rendu ; le pare-feu parcourt la chaîne et répond 403.
            for ($cause = $erreur; null !== $cause && !$cause instanceof AccessDeniedException; $cause = $cause->getPrevious());
            self::assertInstanceOf(AccessDeniedException::class, $cause);
            self::assertSame(0, $this->base->nombreRestesAFaire());
        }
    }

    public function testUnEtatFalsifieDuComposantEstRejeteSansRienEcrire(): void
    {
        [$projet] = $this->projetDe98Jours();
        [, $lotAutre] = $this->projetDe98Jours('alex-cp');
        $this->ouvrir('camille-cp', $projet);
        $noeud = $this->client->getCrawler()->filter('[data-live-name-value=SaisieResteAFaire]');
        $props = json_decode((string) $noeud->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($props);

        // Un état falsifié (lot d'un autre projet) est rejeté par la somme de contrôle du composant ; l'identifiant
        // d'un lot étranger placé dans une page légitime ne passe donc pas, et rien n'est écrit.
        $props['lotId'] = $lotAutre;
        $this->client->request('POST', (string) $noeud->attr('data-live-url-value') . '/saisir', ['data' => json_encode(['props' => $props, 'updated' => ['jours' => '5']], JSON_THROW_ON_ERROR)], [], ['HTTPS' => 'on', 'HTTP_ACCEPT' => 'application/vnd.live-component+html']);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(0, $this->base->nombreRestesAFaire());
    }

    public function testLaFicheDUnProjetDUnAutreChefDeProjetEstRefusee(): void
    {
        [$projet] = $this->projetDe98Jours('alex-cp');

        $this->ouvrir('camille-cp', $projet, 403);

        self::assertSame(0, $this->base->nombreRestesAFaire());
    }

    public function testLeDirecteurVoitLHistoriqueSansFormulaireDeSaisie(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->base->ajouterResteAFaire($lot, '44.5');

        $this->ouvrir('dominique-dp', $projet);

        $page = $this->client->getCrawler();
        self::assertCount(0, $page->filter('input[name=jours]'));
        self::assertSame(['44,50 j'], $page->filter('[data-historique] [data-saisie-jours]')->each(static fn($n): string => trim($n->text())));
    }

    public function testLEcranEtLApiEnregistrentLaMemeSaisie(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);
        $this->saisir('12.5', 'Même note');
        $this->client->jsonRequest('POST', '/api/v1/lots/' . $lot . '/restes-a-faire', ['jours' => '12.5', 'commentaire' => 'Même note'], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);

        $lignes = $this->connexion->fetchAllAssociative('SELECT lot_id, profil_code, jours, commentaire, saisi_par FROM reste_a_faire');

        self::assertCount(2, $lignes);
        self::assertSame($lignes[0], $lignes[1]);
    }

    /** @return array{string, string} projet et lot */
    private function projetDe98Jours(string $chef = 'camille-cp'): array
    {
        $projet = $this->base->creerProjet($chef, '94500', '135');
        $lot = $this->base->creerLot($projet, '135');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');

        return [$projet, $lot];
    }

    private function saisir(string $jours, string $commentaire = ''): void
    {
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'saisir', ['jours' => $jours, 'commentaire' => $commentaire]);
    }

    private function ouvrir(string $profil, string $projet, int $statut = 200): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet);
        self::assertResponseStatusCodeSame($statut);
    }
}
