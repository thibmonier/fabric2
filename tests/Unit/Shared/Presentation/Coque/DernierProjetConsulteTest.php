<?php

declare(strict_types=1);

namespace App\Tests\Unit\Shared\Presentation\Coque;

use App\Shared\Presentation\Web\Coque\DernierProjetConsulte;
use App\Shared\Presentation\Web\Coque\MemoriserDernierProjet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelInterface;

// Revue des maquettes : « Fiche projet » et « Point hebdomadaire » de la barre latérale ouvrent le dernier projet consulté (session).
final class DernierProjetConsulteTest extends TestCase
{
    public function testSansProjetConsulteRienNEstMemorise(): void
    {
        self::assertNull((new DernierProjetConsulte($this->requetes()))->identifiant());
    }

    public function testLeDernierProjetMemoriseEstRendu(): void
    {
        $dernier = new DernierProjetConsulte($this->requetes());
        $dernier->memoriser('p1');
        $dernier->memoriser('p2');

        self::assertSame('p2', $dernier->identifiant());
    }

    public function testSansRequeteOuSansSessionIlNYAPasDeProjet(): void
    {
        self::assertNull((new DernierProjetConsulte(new RequestStack()))->identifiant());
        $requetes = new RequestStack();
        $requetes->push(new Request());
        self::assertNull((new DernierProjetConsulte($requetes))->identifiant());
    }

    /** @return iterable<string, array{string, int, bool}> */
    public static function reponses(): iterable
    {
        yield 'fiche affichée' => ['projet_voir', 200, true];
        yield 'point hebdomadaire affiché' => ['projet_point_hebdo', 200, true];
        yield 'accès refusé (le projet n\'a pas été vu)' => ['projet_voir', 403, false];
        yield 'projet inconnu' => ['projet_voir', 404, false];
        yield 'autre écran' => ['projets', 200, false];
    }

    #[DataProvider('reponses')]
    public function testSeuleUneReponseReussieDUnEcranDeProjetMemoriseLeProjet(string $route, int $statut, bool $memorise): void
    {
        $requetes = $this->requetes();
        $requete = $requetes->getMainRequest() ?? throw new \LogicException();
        $requete->attributes->set('_route', $route);
        $requete->attributes->set('_route_params', ['id' => 'p9']);
        $evenement = new ResponseEvent($this->createStub(KernelInterface::class), $requete, HttpKernelInterface::MAIN_REQUEST, new Response('', $statut));

        (new MemoriserDernierProjet(new DernierProjetConsulte($requetes)))($evenement);

        self::assertSame($memorise ? 'p9' : null, (new DernierProjetConsulte($requetes))->identifiant());
    }

    private function requetes(): RequestStack
    {
        $requete = new Request();
        $requete->setSession(new Session(new MockArraySessionStorage()));
        $requetes = new RequestStack();
        $requetes->push($requete);

        return $requetes;
    }
}
