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
        foreach (['dev_back', 'dev_front', 'qa', 'architecte'] as $profil) {
            $this->base->creerCollaborateur($profil);
        }
    }

    public function testLeChefDeProjetSaisitUnResteAFaireParProfilEtVoitLAtterrissageRecalcule(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);

        $this->saisir($lot, ['dev_back' => '12,5']);

        self::assertResponseIsSuccessful();
        $ligne = $this->connexion->fetchAssociative('SELECT lot_id, profil_code, jours, saisi_par, commentaire FROM reste_a_faire');
        self::assertIsArray($ligne);
        self::assertSame([$lot, 'dev_back', '12.50', 'camille-cp', null], [$ligne['lot_id'], $ligne['profil_code'], $ligne['jours'], $ligne['saisi_par'], $ligne['commentaire']]);
        $this->ouvrir('camille-cp', $projet);
        self::assertSame("111\u{A0}j", trim($this->client->getCrawler()->filter('[data-indicateur=atterrissage]')->text()));
    }

    public function testDeuxProfilsSaisisAvecUnCommentaireAjoutentDeuxLignesEtLeTotalDuLotLesSomme(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);

        $this->saisir($lot, ['qa' => '24', 'dev_back' => '16'], 'Recette allégée');

        $lignes = $this->connexion->fetchAllAssociative('SELECT profil_code, jours, commentaire FROM reste_a_faire ORDER BY profil_code');
        self::assertSame([['dev_back', '16.00', 'Recette allégée'], ['qa', '24.00', 'Recette allégée']], array_map(static fn(array $l): array => array_values($l), $lignes));
        $page = $this->client->getCrawler();
        self::assertSame('40 j', trim($page->filter('[data-total-lot]')->text()));
        self::assertStringContainsString('2 profils saisis', $page->filter('[role=status]')->text());
    }

    public function testLHistoriqueListeLesSaisiesLaPlusRecenteEnPremierAvecLeurProfil(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->base->ajouterResteAFaire($lot, '8', '2026-12-01T09:00:00+01:00');
        $this->ouvrir('camille-cp', $projet);
        foreach (['30', '20', '12.5'] as $jours) {
            $this->saisir($lot, ['dev_back' => $jours]);
            $this->ouvrir('camille-cp', $projet);
        }

        $page = $this->client->getCrawler();
        $valeurs = $page->filter('[data-historique] [data-saisie-jours]')->each(static fn($n): string => trim($n->text()));
        $profils = $page->filter('[data-historique] [data-saisie-profil]')->each(static fn($n): string => trim($n->text()));

        self::assertSame(['12,50 j', '20,00 j', '30,00 j', '8,00 j'], $valeurs);
        self::assertSame(['Dév. back', 'Dév. back', 'Dév. back', 'Non ventilé'], $profils);
        $auteur = $page->filter('[data-historique] [data-saisie-auteur]')->first()->text();
        self::assertStringContainsString('Camille', $auteur);
        self::assertStringNotContainsString('camille-cp', $auteur);
    }

    public function testUneSaisieSansProfilSAfficheNonVentileEtUneSaisieParProfilLaRemplace(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->base->ajouterResteAFaire($lot, '28', '2026-12-01T09:00:00+01:00');
        $this->ouvrir('camille-cp', $projet);
        $page = $this->client->getCrawler();
        self::assertStringContainsString('28 j', $page->filter('[data-non-ventile]')->text());
        self::assertStringContainsString('Non ventilé', $page->filter('[data-non-ventile]')->text());
        self::assertSame('28 j', trim($page->filter('[data-total-lot]')->text()));

        $this->saisir($lot, ['dev_back' => '8', 'qa' => '28']);

        $page = $this->client->getCrawler();
        self::assertCount(0, $page->filter('[data-non-ventile]'));
        self::assertSame('36 j', trim($page->filter('[data-total-lot]')->text()));
        self::assertStringContainsString('remplacée', $page->filter('[role=status]')->text());
        self::assertStringContainsString('de 28 j à 36 j', $page->filter('[role=status]')->text());
    }

    public function testUneValeurInvalideAfficheUnMessageSurLeChampEtUnResumeSansRienEnregistrer(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);

        $this->saisir($lot, ['dev_back' => '-3', 'qa' => '12,345', 'dev_front' => 'dix', 'architecte' => '5']);

        self::assertResponseIsSuccessful();
        $page = $this->client->getCrawler();
        foreach (['dev_back' => 'supérieur ou égal à zéro', 'qa' => 'Deux décimales au plus', 'dev_front' => 'Saisissez un nombre'] as $profil => $message) {
            $champ = $page->filter('input[data-profil="' . $profil . '"]');
            self::assertSame('true', $champ->attr('aria-invalid'), $profil);
            $erreur = $page->filter('#' . $champ->attr('aria-describedby'));
            self::assertStringContainsString($message, $erreur->text());
            self::assertSame('alert', $erreur->attr('role'));
        }
        self::assertStringContainsString('3 champs à corriger', $page->filter('[data-resume-erreurs]')->text());
        self::assertSame('alert', $page->filter('[data-resume-erreurs]')->attr('role'));
        self::assertSame('false', $page->filter('input[data-profil="architecte"]')->attr('aria-invalid') ?? 'false');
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

    public function testChaqueProfilADesChampsLibelleEtUnSeulBoutonEnregistreLaVentilation(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->base->ajouterResteAFaire($lot, '28', profilCode: 'dev_back');
        $this->ouvrir('camille-cp', $projet);

        $page = $this->client->getCrawler();
        $champ = $page->filter('input[data-profil="dev_back"]');

        self::assertSame('Reste à faire Dév. back, en jours', $champ->attr('aria-label'));
        self::assertSame('28', $champ->attr('value'));
        self::assertSame('', $page->filter('input[data-profil="qa"]')->attr('value'));
        self::assertStringContainsString('Non saisi', $page->filter('li[data-profil="qa"]')->text());
        self::assertSame('Enregistrer la ventilation', trim($page->filter('button[data-enregistrer]')->text()));
        self::assertCount(1, $page->filter('button[data-enregistrer]'));
        self::assertSame('Lot', trim($page->filter('label[for=raf-lot]')->text()));
        self::assertSame('lot', $page->filter('select#raf-lot')->attr('data-model'));
    }

    public function testLeComposantRefuseLaSaisieSurUnProjetQuiNEstPasCeluiDuChefDeProjet(): void
    {
        [$projetAutre, $lotAutre] = $this->projetDe98Jours('alex-cp');

        try {
            $composant = $this->createLiveComponent('SaisieResteAFaire', ['projetId' => $projetAutre], $this->client)
                ->actingAs(new UtilisateurSecurise(new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet)));
            $composant->set('lot', $lotAutre)->set('valeurs', [$lotAutre => ['dev_back' => '5']])->call('enregistrer');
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
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'enregistrer', ['lot' => $lotAutre, 'valeurs.' . $lotAutre . '.dev_back' => '5']);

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
        $this->client->request('POST', (string) $noeud->attr('data-live-url-value') . '/enregistrer', ['data' => json_encode(['props' => $props, 'updated' => ['valeurs.' . $lotAutre . '.dev_back' => '5'], 'args' => []], JSON_THROW_ON_ERROR)], [], ['HTTPS' => 'on', 'HTTP_ACCEPT' => 'application/vnd.live-component+html']);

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
        self::assertCount(0, $page->filter('input[data-profil]'));
        self::assertCount(0, $page->filter('button[data-enregistrer]'));
        self::assertSame(['44,50 j'], $page->filter('[data-historique] [data-saisie-jours]')->each(static fn($n): string => trim($n->text())));
    }

    public function testLEcranEtLApiEnregistrentLaMemeSaisie(): void
    {
        [$projet, $lot] = $this->projetDe98Jours();
        $this->ouvrir('camille-cp', $projet);
        $this->saisir($lot, ['dev_back' => '12.5']);
        $this->client->jsonRequest('POST', '/api/v1/lots/' . $lot . '/restes-a-faire', ['jours' => '12.5', 'profil' => 'dev_back'], ['HTTP_ACCEPT' => 'application/json']);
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

    /** @param array<string, string> $parProfil */
    private function saisir(string $lot, array $parProfil, string $commentaire = ''): void
    {
        $modifies = ['lot' => $lot, 'commentaire' => $commentaire];
        foreach ($parProfil as $profil => $jours) {
            $modifies['valeurs.' . $lot . '.' . $profil] = $jours;
        }
        ComposantLive::appeler($this->client, $this->client->getCrawler(), 'enregistrer', $modifies);
    }

    private function ouvrir(string $profil, string $projet, int $statut = 200): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '/projets/' . $projet . '/reste-a-faire');
        self::assertResponseStatusCodeSame($statut);
    }
}
