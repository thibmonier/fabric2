<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\Transaction;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Integration\Infrastructure\AdaptateurParSource;
use App\Integration\Infrastructure\Csv\CsvSourceAdapter;
use App\Integration\Infrastructure\Fixtures\CorrespondancesFloatFixtures;
use App\Integration\Infrastructure\Fixtures\JeuFictifFixtures;
use App\Integration\Infrastructure\Fixtures\SourcesFixtures;
use App\Integration\Infrastructure\Float\AffectationsFloatSimulees;
use App\Integration\Infrastructure\Float\ClientGetSeulement;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use App\Integration\Infrastructure\Float\SondeFloat;
use App\Integration\Presentation\Cli\VerifierConnecteursCommand;
use App\Projet\Infrastructure\Ia\SondeAnthropic;
use App\Shared\Application\ProjetsModifies;
use App\Shared\Domain\Horloge;
use App\Tests\Support\Projet\TransportFactice;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

// Étapes de US-043 : l'import Float simulé sur le jeu fictif de demo et la commande de vérification des connecteurs (jamais d'appel réel).
final class ConnecteursContext implements Context
{
    private const string JETON = 'jeton-secret-de-test-ne-jamais-afficher';
    private const string CLE = 'cle-secrete-de-test-ne-jamais-afficher';

    private int $requetesFloat = 0;
    private int $requetesAnthropic = 0;
    private string $sortie = '';
    private string $importId = '';

    public function __construct(
        private readonly Connection $connexion,
        private readonly EntityManagerInterface $entityManager,
        private readonly ImportRepository $imports,
        private readonly SourceRepository $sources,
        private readonly EcritureDonnees $ecriture,
        private readonly StockageFichiers $stockage,
        private readonly Horloge $horloge,
        private readonly Transaction $transaction,
        private readonly ProjetsModifies $projets,
        private readonly JeuFictifFixtures $jeu,
        private readonly CorrespondancesFloatFixtures $correspondances,
    ) {}

    #[Given('sur l\'import Float de demo, le jeu fictif et ses correspondances Float sont chargés')]
    public function leJeuEstCharge(): void
    {
        (new SourcesFixtures())->load($this->entityManager);
        $this->jeu->load($this->entityManager);
        $this->correspondances->load($this->entityManager);
    }

    #[When('sur l\'import Float de demo, l\'import simulé est lancé')]
    public function lImportSimuleEstLance(): void
    {
        $source = $this->sources->parCode('float_api') ?? throw new \RuntimeException('float_api absente.');
        $import = Import::recevoir($this->imports->prochaineIdentite(), $source, TypeObjet::Affectations, $this->horloge->maintenant());
        $this->imports->enregistrer($import);
        $this->importId = $import->id;
        $simule = new AffectationsFloatSimulees(\dirname(__DIR__, 2) . '/fixtures/float/affectations.json', $this->horloge);
        $adaptateur = new AdaptateurParSource(new CsvSourceAdapter(), new FloatSourceAdapter($simule, $this->horloge));
        (new ImporterLotHandler($this->imports, $adaptateur, new ValidateurLigne(), $this->ecriture, $this->stockage, $this->horloge, $this->transaction, $this->projets))(new ImporterLot($import->id, 'float://api'));
    }

    #[Then('sur l\'import Float de demo, l\'import est appliqué avec une seule anomalie :type')]
    public function uneSeuleAnomalie(string $type): void
    {
        $statut = $this->connexion->fetchOne('SELECT statut FROM import WHERE id = :id', ['id' => $this->importId]);
        Verifier::egal('applique', $statut, 'Statut de l\'import Float simulé.');
        Verifier::egal([$type], $this->connexion->fetchFirstColumn('SELECT type FROM anomalie'), 'Anomalies enregistrées.');
    }

    #[Then('sur l\'import Float de demo, les autres allocations sont visibles dans le staffing')]
    public function lesAutresSontVisibles(): void
    {
        $nombre = $this->connexion->fetchOne("SELECT COUNT(*) FROM affectation a JOIN source s ON s.id = a.source_id WHERE s.code = 'float_api'");
        Verifier::vrai(\is_int($nombre) && $nombre > 0, 'Des affectations Float sont enregistrées.');
    }

    #[When('sur la sonde des connecteurs, je lance la vérification avec Float qui répond :statut et Anthropic non configuré')]
    public function verificationAvecFloat(int $statut): void
    {
        $this->lancer(self::JETON, '', $statut);
    }

    #[When('sur la sonde des connecteurs, je lance la vérification avec Float qui répond :statut et Anthropic qui refuse la facturation en citant la clé')]
    public function verificationAvecRefusDeFacturation(int $statut): void
    {
        $this->lancer(self::JETON, self::CLE, $statut, new TransportFactice(400, '{"type":"error","error":{"type":"billing_error","message":"credit balance is too low ' . self::CLE . '"}}'));
    }

    #[When('sur la sonde des connecteurs, je lance la vérification avec Float qui répond :statut et Anthropic qui répond une erreur 400 sans rapport')]
    public function verificationAvecUneAutre400(int $statut): void
    {
        $this->lancer(self::JETON, self::CLE, $statut, new TransportFactice(400, '{"type":"error","error":{"type":"invalid_request_error","message":"champ invalide ' . self::CLE . '"}}'));
    }

    #[When('sur la sonde des connecteurs, je lance la vérification sans aucune clé')]
    public function verificationSansCle(): void
    {
        $this->lancer('', '', 200);
    }

    #[Then('sur la sonde des connecteurs, la sortie indique :texte')]
    public function laSortieIndique(string $texte): void
    {
        Verifier::vrai(str_contains($this->sortie, $texte), \sprintf('La sortie contient « %s » : %s', $texte, $this->sortie));
    }

    #[Then('sur la sonde des connecteurs, la sortie n\'indique pas :texte')]
    public function laSortieNIndiquePas(string $texte): void
    {
        Verifier::vrai(!str_contains($this->sortie, $texte), \sprintf('La sortie ne contient pas « %s » : %s', $texte, $this->sortie));
    }

    #[Then('sur la sonde des connecteurs, aucun jeton ni aucune clé n\'apparaît en sortie')]
    public function aucunSecret(): void
    {
        Verifier::vrai(!str_contains($this->sortie, self::JETON) && !str_contains($this->sortie, self::CLE), 'Aucun secret en sortie.');
    }

    #[Then('sur la sonde des connecteurs, aucun appel réseau n\'a été fait')]
    public function aucunAppel(): void
    {
        Verifier::egal(0, $this->requetesFloat + $this->requetesAnthropic, 'Appels reçus par les transports simulés.');
    }

    private function lancer(string $jeton, string $cle, int $statutFloat, ?TransportFactice $transport = null): void
    {
        $this->requetesFloat = $this->requetesAnthropic = 0;
        $float = new MockHttpClient(function () use ($statutFloat): MockResponse {
            ++$this->requetesFloat;

            return new MockResponse('{"secret":"' . self::JETON . '"}', ['http_code' => $statutFloat]);
        }, 'https://api.float.test/v3/');
        $transport ??= new TransportFactice(200, '{}');
        $commande = new VerifierConnecteursCommand([
            new SondeFloat(new ClientGetSeulement($float), $jeton, '' === $jeton ? '' : 'contact@exemple.test'),
            new SondeAnthropic($cle, 'claude-opus-5-6', $transport),
        ]);
        $application = new Application();
        $application->addCommand($commande);
        $testeur = new CommandTester($application->find('app:verifier-connecteurs'));
        $testeur->execute([]);
        $this->sortie = $testeur->getDisplay();
        $this->requetesAnthropic = $transport->appels;
    }
}
