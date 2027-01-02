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
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-007 et US-033 : composant SaisieResteAFaire de la fiche projet (un tableau pour tous les lots) et parité avec l'API.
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

        $this->saisir($lot, '12,5');

        self::assertResponseIsSuccessful();
        $ligne = $this->connexion->fetchAssociative('SELECT lot_id, jours, saisi_par, commentaire, saisi_le FROM reste_a_faire');
        self::assertIsArray($ligne);
        self::assertSame([$lot, '12.50', 'camille-cp', null], [$ligne['lot_id'], $ligne['jours'], $ligne['saisi_par'], $ligne['commentaire']]);
        $this->ouvrir('camille-cp', $projet);
        self::assertSame("111\u{A0}j", trim($this->client->getCrawler()->filter('[data-indicateur=atterrissage]')->text()));
    }

    public function testLHistoriqueListeLesSaisiesLaPlusRecenteEnPremier(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);
        foreach (['30', '20', '12.5'] as $jours) {
            $this->saisir($lot, $jours);
            $this->ouvrir('camille-cp', $projet);
        }

        $valeurs = $this->client->getCrawler()->filter('[data-historique] [data-saisie-jours]')->each(static fn($n): string => trim($n->text()));

        self::assertSame(['12,50 j', '20,00 j', '30,00 j'], $valeurs);
        $auteur = $this->client->getCrawler()->filter('[data-historique] [data-saisie-auteur]')->first()->text();
        self::assertStringContainsString('Camille', $auteur);
        self::assertStringNotContainsString('camille-cp', $auteur);
        $derniere = $this->client->getCrawler()->filter('[data-derniere-saisie]')->first()->text();
        self::assertStringContainsString('Camille', $derniere);
        self::assertStringNotContainsString('camille-cp', $derniere);
    }

    public function testUneValeurNegativeOuNonNumeriqueAfficheUnMessageSurLeChampSansRienEnregistrer(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);

        foreach (['-3', 'beaucoup'] as $valeur) {
            $this->saisir($lot, $valeur);

            self::assertResponseIsSuccessful();
            $page = $this->client->getCrawler();
            $champ = $page->filter('tr[data-lot="' . $lot . '"] input[type=text]');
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

    public function testLeChampEtLeBoutonOntUnLibelleEtLeBoutonEstDesactiveTantQueRienNeChange(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->base->ajouterResteAFaire($lot, '28');
        $this->ouvrir('camille-cp', $projet);

        $ligne = $this->client->getCrawler()->filter('tr[data-lot="' . $lot . '"]');

        self::assertSame('Nouveau reste à faire du lot Lot unique, en jours', $ligne->filter('input[type=text]')->attr('aria-label'));
        self::assertSame('28', $ligne->filter('input[type=text]')->attr('value'));
        self::assertSame('28', $ligne->filter('input[type=text]')->attr('data-raf-modifie-enregistre-param'));
        self::assertSame('Enregistrer', trim($ligne->filter('button[data-enregistrer]')->text()));
        self::assertNotNull($ligne->filter('button[data-enregistrer]')->attr('disabled'));
        self::assertSame('raf-modifie', $this->client->getCrawler()->filter('[data-controller~=raf-modifie]')->first()->attr('data-controller'));
    }

    public function testLeComposantRefuseLaSaisieSurUnProjetQuiNEstPasCeluiDuChefDeProjet(): void
    {
        [$projetAutre, $lotAutre] = $this->projetDe98Jours('alex-cp');

        try {
            $composant = $this->createLiveComponent('SaisieResteAFaire', ['projetId' => $projetAutre], $this->client)
                ->actingAs(new UtilisateurSecurise(new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet)));
            $composant->set('valeurs', [$lotAutre => '5'])->call('saisir', ['lot' => $lotAutre]);
            self::fail('La saisie sur le projet d\'un autre chef de projet doit être refusée.');
        } catch (\Throwable $erreur) {
            // Twig enveloppe l'exception du rendu ; la 404 hors périmètre (US-065) est retrouvée dans la chaîne.
            for ($cause = $erreur; null !== $cause && !$cause instanceof NotFoundHttpException; $cause = $cause->getPrevious());
            self::assertInstanceOf(NotFoundHttpException::class, $cause);
            self::assertSame(0, $this->base->nombreRestesAFaire());
        }
    }

    public function testUnLotQuiNEstPasDuProjetAffichePasEstRefuseSansRienEcrire(): void
    {
        [$projet] = $this->projetDe98Jours();
        [, $lotAutre] = $this->projetDe98Jours('alex-cp');
        $this->ouvrir('camille-cp', $projet);

        // L'argument de l'action n'est pas protégé par la somme de contrôle : le composant vérifie lui-même l'appartenance du lot.
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'saisir', ['valeurs.' . $lotAutre => '5'], 'SaisieResteAFaire', ['lot' => $lotAutre]);

        self::assertResponseStatusCodeSame(404);
        self::assertSame(0, $this->base->nombreRestesAFaire());
    }

    public function testUnEtatFalsifieDuComposantEstRejeteSansRienEcrire(): void
    {
        [$projet] = $this->projetDe98Jours();
        [$projetAutre, $lotAutre] = $this->projetDe98Jours('alex-cp');
        $this->ouvrir('camille-cp', $projet);
        $noeud = $this->client->getCrawler()->filter('[data-live-name-value=SaisieResteAFaire]');
        $props = json_decode((string) $noeud->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($props);

        // Un état falsifié (projet d'un autre chef) est rejeté par la somme de contrôle du composant : rien n'est écrit.
        $props['projetId'] = $projetAutre;
        $this->client->request('POST', (string) $noeud->attr('data-live-url-value') . '/saisir', ['data' => json_encode(['props' => $props, 'updated' => ['valeurs.' . $lotAutre => '5'], 'args' => ['lot' => $lotAutre]], JSON_THROW_ON_ERROR)], [], ['HTTPS' => 'on', 'HTTP_ACCEPT' => 'application/vnd.live-component+html']);

        self::assertResponseStatusCodeSame(400);
        self::assertSame(0, $this->base->nombreRestesAFaire());
    }

    public function testLaFicheDUnProjetDUnAutreChefDeProjetEstRefusee(): void
    {
        [$projet] = $this->projetDe98Jours('alex-cp');

        $this->ouvrir('camille-cp', $projet, 404);

        self::assertSame(0, $this->base->nombreRestesAFaire());
    }

    public function testLeDirecteurVoitLHistoriqueSansFormulaireDeSaisie(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->base->ajouterResteAFaire($lot, '44.5');

        $this->ouvrir('dominique-dp', $projet);

        $page = $this->client->getCrawler();
        self::assertCount(0, $page->filter('tr[data-lot] input'));
        self::assertCount(0, $page->filter('button[data-enregistrer]'));
        self::assertSame(['44,50 j'], $page->filter('[data-historique] [data-saisie-jours]')->each(static fn($n): string => trim($n->text())));
    }

    public function testLEcranEtLApiEnregistrentLaMemeSaisie(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);
        $this->saisir($lot, '12.5');
        $this->client->jsonRequest('POST', '/api/v1/lots/' . $lot . '/restes-a-faire', ['jours' => '12.5'], ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseStatusCodeSame(201);

        $lignes = $this->connexion->fetchAllAssociative('SELECT lot_id, profil_code, jours, commentaire, saisi_par FROM reste_a_faire');

        self::assertCount(2, $lignes);
        self::assertSame($lignes[0], $lignes[1]);
    }

    /** @return array{string, string} projet et lot */
    private function projetDe98Jours(string $chef = 'camille-cp'): array
    {
        $projet = $this->base->creerProjet($chef, '94500', '135');
        $lot = $this->base->creerLot($projet, '135', 'Lot unique');
        $this->base->ajouterTemps($projet, $lot, '2026-01-05', '98');

        return [$projet, $lot];
    }

    private function saisir(string $lot, string $jours): void
    {
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'saisir', ['valeurs.' . $lot => $jours], 'SaisieResteAFaire', ['lot' => $lot]);
    }

    private function ouvrir(string $profil, string $projet, int $statut = 200): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet . '/reste-a-faire');
        self::assertResponseStatusCodeSame($statut);
    }
}
