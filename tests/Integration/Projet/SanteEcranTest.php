<?php

declare(strict_types=1);

namespace App\Tests\Integration\Projet;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-016 : la santé calculée (libellé, forme, couleur) sur la liste, l'accueil, la fiche et l'API ; mêmes valeurs partout.
final class SanteEcranTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private BaseProjets $base;
    private string $rouge;
    private string $orange;
    private string $jamaisEvalue;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        $this->base = new BaseProjets(self::getContainer()->get(Connection::class));
        $this->rouge = $this->base->creerProjet('camille-cp', '100000', '100');
        $this->orange = $this->base->creerProjet('camille-cp', '100000', '100');
        $this->jamaisEvalue = $this->base->creerProjet('camille-cp', '100000', '100');
        $this->ecrireSante($this->rouge, 'rouge');
        $this->ecrireSante($this->orange, 'orange');
    }

    public function testLaListeDitLaSanteEnToutesLettresEtSignaleLeRougeSansAnalyse(): void
    {
        $this->ouvrir('/projets');

        self::assertSame('Critique', $this->celluleSante($this->rouge));
        self::assertStringContainsString('Aucune analyse du chef de projet', $this->ligne($this->rouge));
        self::assertSame('À surveiller', $this->celluleSante($this->orange));
        self::assertStringNotContainsString('Aucune analyse', $this->ligne($this->orange));
        // Jamais évalué : ni vert ni rouge, l'absence est dite.
        self::assertCount(0, $this->client->getCrawler()->filter('[data-projet="' . $this->jamaisEvalue . '"] [data-sante]'));
        self::assertCount(1, $this->client->getCrawler()->filter('[data-projet="' . $this->jamaisEvalue . '"] .vide[data-sante], [data-projet="' . $this->jamaisEvalue . '"] .vide'));
    }

    public function testLAccueilDuChefDeProjetPorteLaMemeSante(): void
    {
        $this->ouvrir('/accueil');

        self::assertSame('Critique', $this->celluleSante($this->rouge));
        self::assertSame('À surveiller', $this->celluleSante($this->orange));
    }

    public function testLaFicheAfficheLaSanteDansLEntete(): void
    {
        $this->ouvrir('/projets/' . $this->rouge);

        $badge = $this->client->getCrawler()->filter('.titre-page [data-sante]');
        self::assertCount(1, $badge);
        self::assertSame('rouge', $badge->attr('data-sante'));
        self::assertStringContainsString('Critique', $badge->text());
        self::assertStringContainsString('Aucune analyse du chef de projet', $this->client->getCrawler()->filter('.titre-page')->text());
    }

    public function testLApiExposeLeStatutCalculeDansLaListeEtLeDetail(): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);

        $liste = $this->json('/api/v1/projets');
        $parId = [];
        foreach ($liste as $ligne) {
            \is_array($ligne) && \is_string($ligne['id']) && $parId[$ligne['id']] = $ligne;
        }
        self::assertSame(['rouge', true], [$parId[$this->rouge]['statutCalcule'] ?? null, $parId[$this->rouge]['sansAnalyse'] ?? null]);
        self::assertSame(['orange', false], [$parId[$this->orange]['statutCalcule'] ?? null, $parId[$this->orange]['sansAnalyse'] ?? null]);
        self::assertNull($parId[$this->jamaisEvalue]['statutCalcule'] ?? 'absent');

        $detail = $this->json('/api/v1/projets/' . $this->rouge);
        self::assertSame('rouge', $detail['statutCalcule'] ?? null);
    }

    private function ecrireSante(string $projet, string $sante): void
    {
        $jour = (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('Y-m-d');
        self::getContainer()->get(Connection::class)->executeStatement(
            "INSERT INTO fait_quotidien_projet (projet_id, jour, consomme_jours, raf_jours, statut_calcule, sante_calculee) VALUES (:p, :j, 0, NULL, 'raf_incomplet', :s)",
            ['p' => $projet, 'j' => $jour, 's' => $sante],
        );
    }

    private function ouvrir(string $chemin): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => 'camille-cp']);
        $this->client->request('GET', $chemin);
        self::assertResponseIsSuccessful();
    }

    private function celluleSante(string $projet): string
    {
        return trim($this->client->getCrawler()->filter('[data-projet="' . $projet . '"] [data-sante] ')->first()->text());
    }

    private function ligne(string $projet): string
    {
        return $this->client->getCrawler()->filter('[data-projet="' . $projet . '"]')->first()->text();
    }

    /** @return array<mixed> */
    private function json(string $chemin): array
    {
        $this->client->request('GET', $chemin, server: ['HTTP_ACCEPT' => 'application/json']);
        self::assertResponseIsSuccessful();
        $donnees = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertIsArray($donnees);

        return $donnees;
    }
}
