<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Acces\Domain\Role;
use App\Acces\Domain\Utilisateur;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\Common\DataFixtures\Purger\ORMPurger;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Cookie;

// Étapes de US-001 : choisir un profil, arriver sur l'accueil, se déconnecter, par l'écran ou par l'API.
final class ConnexionContext implements Context
{
    private ?Cookie $cookieDeSession = null;

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[Given('les profils de démonstration chargés')]
    public function lesProfilsDeDemonstration(): void
    {
        // Données propres au scénario, sans passer par Foundry (son état statique ne survit pas au redémarrage du noyau).
        // TRUNCATE ... CASCADE : les clés étrangères entre modules (import, projets, temps) ne sont pas dans le mapping ORM.
        $purger = new ORMPurger($this->entityManager);
        $purger->setPurgeMode(ORMPurger::PURGE_MODE_TRUNCATE);
        $purger->purge();
        foreach ([
            new Utilisateur('camille-cp', 'Camille', Role::ChefDeProjet),
            new Utilisateur('dominique-dp', 'Dominique', Role::Directeur),
            new Utilisateur('admin', 'Administrateur démo', Role::Administrateur),
        ] as $utilisateur) {
            $this->entityManager->persist($utilisateur);
        }
        $this->entityManager->flush();
    }

    #[Given('je suis connecté avec le profil :nom')]
    public function jeSuisConnecte(string $nom): void
    {
        $this->jeChoisisLeProfil($nom);
    }

    #[When('je choisis le profil :nom sur la page de connexion')]
    public function jeChoisisLeProfil(string $nom): void
    {
        // La page de connexion est réservée aux visiteurs : changer de profil, c'est repartir d'un navigateur sans session.
        $this->navigateur->client()->getCookieJar()->clear();
        $this->navigateur->appeler('GET', '/connexion');
        $formulaire = $this->navigateur->client()->getCrawler()->selectButton($nom)->form();
        $this->navigateur->client()->submit($formulaire);
        $this->memoriserCookie();
    }

    #[When('j\'ouvre une session API avec le profil :code')]
    public function jOuvreUneSessionApi(string $code): void
    {
        $this->navigateur->appeler('POST', '/api/v1/session', json: json_encode(['profil' => $code], JSON_THROW_ON_ERROR));
        $this->memoriserCookie();
    }

    #[When('je ferme la session API')]
    public function jeFermeLaSessionApi(): void
    {
        $this->navigateur->appeler('DELETE', '/api/v1/session');
    }

    #[When('je me déconnecte')]
    public function jeMeDeconnecte(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        $formulaire = $this->navigateur->client()->getCrawler()->selectButton('Se déconnecter')->form();
        $this->navigateur->client()->submit($formulaire);
    }

    #[Then('le cookie de session est HttpOnly, Secure et SameSite=Lax')]
    public function leCookieDeSessionEstConforme(): void
    {
        $cookie = $this->cookieDeSession ?? throw new \RuntimeException('Aucun cookie de session émis.');

        Verifier::vrai($cookie->isHttpOnly(), 'HttpOnly attendu.');
        Verifier::vrai($cookie->isSecure(), 'Secure attendu.');
        Verifier::egal('lax', $cookie->getSameSite(), 'SameSite.');
    }

    #[Then('j\'arrive sur l\'accueil :role')]
    public function jArriveSurLAccueil(string $role): void
    {
        $this->suivreLaRedirection('/accueil');
        $accueil = $this->navigateur->client()->getCrawler()->filter('[data-accueil]');

        Verifier::egal(1, \count($accueil), 'Un seul accueil attendu.');
        Verifier::egal($role, $accueil->attr('data-accueil'), 'Accueil.');
    }

    #[Then('l\'accueil n\'est pas celui du chef de projet')]
    public function lAccueilNEstPasCeluiDuChefDeProjet(): void
    {
        Verifier::vrai(
            !str_contains($this->navigateur->client()->getCrawler()->filter('h1')->text(), 'Accueil du chef de projet'),
            'L\'accueil du directeur ne doit pas être celui du chef de projet.',
        );
    }

    #[Then('mon nom :nom est affiché dans la coque')]
    public function monNomEstAffiche(string $nom): void
    {
        Verifier::egal($nom, $this->navigateur->client()->getCrawler()->filter('[data-utilisateur]')->text(), 'Nom affiché.');
    }

    #[Then('je suis renvoyé vers la page de connexion')]
    public function jeSuisRenvoyeVersLaPageDeConnexion(): void
    {
        Verifier::vrai($this->navigateur->reponse()->isRedirect(), 'Une redirection est attendue.');
        Verifier::egal('/connexion', $this->cheminDeRedirection(), 'Destination.');
    }

    private function suivreLaRedirection(string $attendu): void
    {
        $reponse = $this->navigateur->reponse();
        Verifier::vrai($reponse->isRedirect(), 'Une redirection est attendue.');
        Verifier::egal($attendu, $this->cheminDeRedirection(), 'Destination.');
        $this->navigateur->client()->followRedirect();
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut de l\'accueil.');
    }

    private function cheminDeRedirection(): ?string
    {
        $chemin = parse_url((string) $this->navigateur->reponse()->headers->get('Location'), PHP_URL_PATH);

        return \is_string($chemin) ? $chemin : null;
    }

    private function memoriserCookie(): void
    {
        foreach ($this->navigateur->reponse()->headers->getCookies() as $cookie) {
            // En test, le stockage de session est factice et nomme son cookie MOCKSESSID ; le nom réel est vérifié
            // par SessionConfigurationTest.
            if (\in_array($cookie->getName(), ['FABRIQUE_SESSION', 'MOCKSESSID'], true)) {
                $this->cookieDeSession = $cookie;
            }
        }
    }
}
