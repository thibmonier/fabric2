<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Infrastructure\Http;

use App\Shared\Infrastructure\Http\BarriereDemo;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\RateLimiter\Storage\InMemoryStorage;

// Barrière d'accès de la démo publique : authentification HTTP basique devant toute l'application, uniquement si les deux variables sont définies.
final class BarriereDemoTest extends TestCase
{
    private string $hash;

    protected function setUp(): void
    {
        // Coûts minimaux : seul le format Argon2id compte pour ces tests.
        $this->hash = password_hash('sésame-de-test', PASSWORD_ARGON2ID, ['memory_cost' => 8, 'time_cost' => 1, 'threads' => 1]);
    }

    public function testEnDemoSansIdentifiantsLAccesEstRefuseAvecUnDefiDeConnexion(): void
    {
        $reponse = $this->repondre($this->barriere(), $this->requete('/accueil'));

        self::assertSame(401, $reponse?->getStatusCode());
        self::assertStringStartsWith('Basic realm=', (string) $reponse->headers->get('WWW-Authenticate'));
    }

    public function testLesBonsIdentifiantsLaissentPasser(): void
    {
        self::assertNull($this->repondre($this->barriere(), $this->requete('/accueil', 'demo', 'sésame-de-test')));
    }

    public function testUnMauvaisMotDePasseOuUnMauvaisUtilisateurSontRefuses(): void
    {
        $barriere = $this->barriere();

        self::assertSame(401, $this->repondre($barriere, $this->requete('/accueil', 'demo', 'autre'))?->getStatusCode());
        self::assertSame(401, $this->repondre($barriere, $this->requete('/accueil', 'intrus', 'sésame-de-test'))?->getStatusCode());
    }

    public function testLaSondeDeSanteResteOuverte(): void
    {
        self::assertNull($this->repondre($this->barriere(), $this->requete('/sante')));
    }

    public function testSansHttpsLAccesEstRefuseMemeAvecLesBonsIdentifiants(): void
    {
        $reponse = $this->repondre($this->barriere(), $this->requete('/accueil', 'demo', 'sésame-de-test', https: false));

        self::assertSame(403, $reponse?->getStatusCode());
        self::assertFalse($reponse->headers->has('WWW-Authenticate'), 'Le mot de passe ne doit pas être demandé en clair.');
    }

    public function testSansLesVariablesLaBarriereEstInactive(): void
    {
        self::assertNull($this->repondre($this->barriere(utilisateur: '', hash: ''), $this->requete('/accueil')));
        self::assertNull($this->repondre($this->barriere(utilisateur: 'demo', hash: ''), $this->requete('/accueil')));
        self::assertNull($this->repondre($this->barriere(utilisateur: '', hash: $this->hash), $this->requete('/accueil')));
    }

    public function testHorsEnvironnementDemoLaBarriereEstInactive(): void
    {
        foreach (['dev', 'test', 'prod'] as $environnement) {
            self::assertNull($this->repondre($this->barriere(environnement: $environnement), $this->requete('/accueil')));
        }
    }

    public function testTropDEchecsDeLaMemeAdresseRepondent429(): void
    {
        $barriere = $this->barriere(echecsParMinute: 2);
        $this->repondre($barriere, $this->requete('/accueil', 'demo', 'x'));
        $this->repondre($barriere, $this->requete('/accueil', 'demo', 'y'));

        $reponse = $this->repondre($barriere, $this->requete('/accueil', 'demo', 'z'));

        self::assertSame(429, $reponse?->getStatusCode());
        self::assertNotNull($reponse->headers->get('Retry-After'));
    }

    public function testUnHashIllisibleRefuseToutAcces(): void
    {
        $reponse = $this->repondre($this->barriere(hash: 'pas-un-hash'), $this->requete('/accueil', 'demo', 'pas-un-hash'));

        self::assertSame(401, $reponse?->getStatusCode());
    }

    private function barriere(string $environnement = 'demo', string $utilisateur = 'demo', ?string $hash = null, int $echecsParMinute = 1000): BarriereDemo
    {
        $limiteur = new RateLimiterFactory(['id' => 'acces_demo', 'policy' => 'sliding_window', 'limit' => $echecsParMinute, 'interval' => '1 minute'], new InMemoryStorage());

        return new BarriereDemo($environnement, $utilisateur, $hash ?? $this->hash, $limiteur, new ArrayAdapter());
    }

    private function requete(string $chemin, ?string $utilisateur = null, ?string $motDePasse = null, bool $https = true): Request
    {
        $serveur = ['REMOTE_ADDR' => '203.0.113.7'] + ($https ? ['HTTPS' => 'on'] : []);
        if (null !== $utilisateur) {
            $serveur += ['PHP_AUTH_USER' => $utilisateur, 'PHP_AUTH_PW' => (string) $motDePasse];
        }

        return Request::create($https ? 'https://demo.example' . $chemin : 'http://demo.example' . $chemin, 'GET', server: $serveur);
    }

    private function repondre(BarriereDemo $barriere, Request $requete): ?Response
    {
        $evenement = new RequestEvent(self::createStub(KernelInterface::class), $requete, HttpKernelInterface::MAIN_REQUEST);
        $barriere($evenement);

        return $evenement->getResponse();
    }
}
