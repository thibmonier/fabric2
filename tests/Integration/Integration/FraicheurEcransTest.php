<?php

declare(strict_types=1);

namespace App\Tests\Integration\Integration;

use App\Acces\Domain\Role;
use App\Acces\Infrastructure\Fixtures\UtilisateurFactory;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\TypeObjet;
use App\Tests\Support\Projet\BaseProjets;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\Uuid;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

// US-023 CA-1, CA-2, CA-4, CA-5 : la mention de fraîcheur par source sur les écrans de chiffres (maquette fraicheur-sources).
final class FraicheurEcransTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;
    private string $projet;

    protected function setUp(): void
    {
        $this->client = self::createClient([], ['HTTPS' => 'on']);
        UtilisateurFactory::createOne(['code' => 'camille-cp', 'nom' => 'Camille', 'role' => Role::ChefDeProjet]);
        UtilisateurFactory::createOne(['code' => 'dominique-dp', 'nom' => 'Dominique', 'role' => Role::Directeur]);
        $connexion = self::getContainer()->get(Connection::class);
        foreach (['csv_everwin' => 'Export CSV Everwin', 'float_api' => 'API Float'] as $code => $libelle) {
            if (false === $connexion->fetchOne('SELECT id FROM source WHERE code = ?', [$code])) {
                $connexion->insert('source', ['id' => Uuid::v7()->toRfc4122(), 'code' => $code, 'libelle' => $libelle]);
            }
        }
        $this->projet = (new BaseProjets($connexion))->creerProjet('camille-cp', '100000', '100');
    }

    /** @return iterable<string, array{string, string}> */
    public static function ecrans(): iterable
    {
        yield 'accueil du directeur' => ['dominique-dp', '/accueil'];
        yield 'accueil du chef de projet' => ['camille-cp', '/accueil'];
        yield 'liste des projets' => ['camille-cp', '/projets'];
        yield 'fiche projet' => ['camille-cp', '@fiche'];
        yield 'détail d\'un chiffre' => ['dominique-dp', '/bu/chiffres/tace'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('ecrans')]
    public function testCA2LesDeuxSourcesSontAfficheesAvecLeurDate(string $profil, string $chemin): void
    {
        $this->importer('csv_everwin', 'applique', '-1 day');
        $this->importer('float_api', 'applique', '-1 day');
        $this->ouvrir($profil, $chemin);

        $mention = $this->mention();
        self::assertStringContainsString('Everwin : ' . $this->hier(), $mention);
        self::assertStringContainsString('Float : ' . $this->hier(), $mention);
        self::assertStringNotContainsString('ancienne', $mention);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('ecrans')]
    public function testCA4UneSourceJamaisImporteeDitAucunImport(string $profil, string $chemin): void
    {
        $this->importer('csv_everwin', 'applique', '-1 day');
        $this->ouvrir($profil, $chemin);

        self::assertStringContainsString('Float : aucun import', $this->mention());
    }

    public function testCA5UnImportRejeteNAvancePasLaDate(): void
    {
        $this->importer('csv_everwin', 'applique', '-3 hours');
        $this->importer('float_api', 'applique', '-1 day');
        $this->importer('float_api', 'rejete', '-1 hour');
        $this->ouvrir('dominique-dp', '/accueil');

        self::assertStringContainsString('Float : ' . $this->hier(), $this->mention());
    }

    public function testUneSourceAncienneLeDitEnToutesLettresAvecSesJours(): void
    {
        $this->importer('csv_everwin', 'applique', '-1 hour');
        $this->importer('float_api', 'applique', '-4 days');
        $this->ouvrir('dominique-dp', '/accueil');

        self::assertStringContainsString('ancienne (4 jours)', $this->mention());
        self::assertSelectorExists('[data-fraicheur-source="float"] .badge');
    }

    private function ouvrir(string $profil, string $chemin): void
    {
        $this->client->jsonRequest('POST', '/api/v1/session', ['profil' => $profil]);
        $this->client->request('GET', '@fiche' === $chemin ? '/projets/' . $this->projet : $chemin);
        self::assertResponseIsSuccessful();
    }

    private function mention(): string
    {
        $noeud = $this->client->getCrawler()->filter('[data-fraicheur]');
        self::assertGreaterThan(0, $noeud->count(), 'La mention de fraîcheur est affichée.');

        return trim((string) preg_replace('/\s+/u', ' ', $noeud->first()->text()));
    }

    private function hier(): string
    {
        return (new \DateTimeImmutable('-1 day', new \DateTimeZone('Europe/Paris')))->format('d/m H:i');
    }

    private function importer(string $code, string $statut, string $quand): void
    {
        $imports = self::getContainer()->get(ImportRepository::class);
        $source = self::getContainer()->get(SourceRepository::class)->parCode($code) ?? throw new \LogicException($code);
        $date = new \DateTimeImmutable($quand);
        $import = Import::recevoir($imports->prochaineIdentite(), $source, TypeObjet::Affectations, $date);
        $import->valider();
        'applique' === $statut ? $import->appliquer(10, $date) : $import->rejeter();
        $imports->enregistrer($import);
    }
}
