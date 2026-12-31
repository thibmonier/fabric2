<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\EcritureDonnees;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\LigneImport;
use App\Integration\Domain\Source;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\Transaction;
use App\Integration\Domain\TypeObjet;
use App\Integration\Domain\ValidateurLigne;
use App\Integration\Domain\VerbeInterdit;
use App\Integration\Infrastructure\AdaptateurParSource;
use App\Integration\Infrastructure\Csv\CsvSourceAdapter;
use App\Integration\Infrastructure\Float\ClientGetSeulement;
use App\Integration\Infrastructure\Float\FloatHttpAffectations;
use App\Integration\Infrastructure\Float\FloatSourceAdapter;
use App\Shared\Application\ProjetsModifies;
use App\Shared\Domain\Horloge;
use App\Tests\Support\Integration\JeuDeDonnees;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\AbstractLogger;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;
use Symfony\Component\Uid\Uuid;

// Étapes de US-024 : l'import Float par l'écran Imports et par l'API, sur un Float simulé (jamais d'appel réel).
final class FloatContext implements Context
{
    private const string JETON = 'jeton-secret-de-test-ne-jamais-afficher';

    /** @var list<array<string, mixed>> */
    private array $allocations = [];
    private bool $jetonRefuse = false;
    /** @var list<array{string, string}> méthode et URL de chaque requête reçue par le transport simulé */
    private array $requetes = [];
    /** @var list<string> */
    private array $journal = [];
    private ?string $verbeRefuse = null;
    private bool $verbeAtteintLeTransport = false;
    private string $importId = '';
    private ?ImporterLot $message = null;

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly Connection $connexion,
        private readonly EntityManagerInterface $entityManager,
        private readonly ImportRepository $imports,
        private readonly SourceRepository $sources,
        private readonly EcritureDonnees $ecriture,
        private readonly StockageFichiers $stockage,
        private readonly Horloge $horloge,
        private readonly Transaction $transaction,
        private readonly ProjetsModifies $projets,
    ) {}

    #[Given('sur l\'import Float, le référentiel de la source Float est chargé')]
    public function leReferentielEstCharge(): void
    {
        // La base est purgée à chaque scénario : la source semée par migration est recréée si elle manque.
        if (null === $this->sources->parCode(Source::FLOAT_API)) {
            $this->entityManager->persist(new Source(Uuid::v7()->toRfc4122(), Source::FLOAT_API, 'API Float'));
            $this->entityManager->flush();
        }
        $source = $this->sources->parCode(Source::FLOAT_API) ?? throw new \RuntimeException('float_api absente.');
        $this->ecriture->appliquer($source, TypeObjet::Clients, JeuDeDonnees::clients());
        // Trois personnes : 250 allocations tiennent en 84 semaines, dans la fenêtre de ±2 ans de l'adaptateur.
        $this->ecriture->appliquer($source, TypeObjet::Collaborateurs, [
            ...JeuDeDonnees::collaborateurs(),
            new LigneImport(3, ['cle_source' => 'C2', 'code' => 'C002', 'nom_affiche' => 'Collaborateur 002', 'facturable' => 'oui', 'capacite_hebdo_jours' => '5', 'profil' => 'dev']),
            new LigneImport(4, ['cle_source' => 'C3', 'code' => 'C003', 'nom_affiche' => 'Collaborateur 003', 'facturable' => 'oui', 'capacite_hebdo_jours' => '5', 'profil' => 'dev']),
        ]);
        $this->ecriture->appliquer($source, TypeObjet::Projets, JeuDeDonnees::projets());
    }

    #[Given('sur l\'import Float, Float répond :nombre allocations d\'une semaine pour la personne :personne sur le projet :projet')]
    public function floatRepondDesAllocations(int $nombre, string $personne, string $projet): void
    {
        for ($i = 1; $i <= $nombre; ++$i) {
            $this->allocations[] = $this->allocation('F' . $i, $personne, $projet);
        }
    }

    #[Given('sur l\'import Float, Float répond une allocation pour la personne :personne sur le projet :projet')]
    public function floatRepondUneAllocation(string $personne, string $projet): void
    {
        $this->allocations[] = $this->allocation('F1', $personne, $projet);
    }

    #[Given('sur l\'import Float, Float répond :nombre allocations réparties sur 2 pages')]
    public function floatRepondEnPages(int $nombre): void
    {
        // Une allocation par couple (personne, semaine) distinct : 250 affectations attendues, une par allocation.
        for ($i = 0; $i < $nombre; ++$i) {
            $lundi = (new \DateTimeImmutable('2027-01-04'))->modify(\sprintf('+%d weeks', intdiv($i, 3)));
            $this->allocations[] = $this->allocation('F' . ($i + 1), 'C' . (1 + $i % 3), 'P1', $lundi->format('Y-m-d'));
        }
    }

    #[Given('sur l\'import Float, Float refuse le jeton avec une erreur 401')]
    public function floatRefuseLeJeton(): void
    {
        $this->jetonRefuse = true;
    }

    #[When('sur l\'import Float, je lance l\'import depuis l\'écran Imports')]
    public function jeLanceDepuisLEcran(): void
    {
        $this->navigateur->appeler('GET', '/imports');
        $client = $this->navigateur->client();
        $client->submit($client->getCrawler()->filter('[data-source-float]')->selectButton('Lancer l’import Float')->form());
        Verifier::egal(303, $this->navigateur->reponse()->getStatusCode(), 'Redirection après le lancement.');
        $this->importId = $this->texte($this->connexion->fetchOne('SELECT id FROM import ORDER BY recu_le DESC LIMIT 1'));
        // Le suivre de la redirection redémarre le noyau et vide la file en mémoire : le message est pris avant.
        $this->message = $this->messageEnFile();
    }

    #[When('sur l\'import Float, je lance l\'import par l\'API')]
    public function jeLanceParLApi(): void
    {
        $this->navigateur->appeler('POST', '/api/v1/imports/float', [], '{}');
        if (202 === $this->navigateur->reponse()->getStatusCode()) {
            $this->importId = $this->texte($this->navigateur->reponseJson()['id'] ?? null);
            $this->message = $this->messageEnFile();
        }
    }

    #[When('sur l\'import Float, le worker traite l\'import')]
    public function leWorkerTraite(): void
    {
        $message = $this->message ?? throw new \LogicException('Aucun import en file.');

        // Même handler que le worker réel ; seul le transport vers Float est remplacé par le simulé.
        (new ImporterLotHandler($this->imports, $this->adaptateur(), new ValidateurLigne(), $this->ecriture, $this->stockage, $this->horloge, $this->transaction, $this->projets))($message);
    }

    #[When('sur l\'import Float, une requête :verbe vers Float est tentée')]
    public function uneRequeteEstTentee(string $verbe): void
    {
        $client = new ClientGetSeulement($this->transportSimule());
        try {
            $client->request($verbe, 'allocations');
        } catch (\Throwable $erreur) {
            $this->verbeRefuse = $erreur instanceof VerbeInterdit ? $verbe : null;
        }
    }

    #[Then('sur l\'import Float, l\'écran annonce que l\'import est lancé')]
    public function lEcranAnnonceLeLancement(): void
    {
        $page = $this->navigateur->client()->followRedirect();
        Verifier::vrai(str_contains($page->filter('[role=status][data-flash-float]')->text(), 'Import Float lancé'), 'Message « Import Float lancé » annoncé (role=status).');
    }

    #[Then('sur l\'import Float, :nombre affectation(s) est/sont enregistrée(s)')]
    public function desAffectations(int $nombre): void
    {
        Verifier::egal($nombre, $this->entier($this->connexion->fetchOne('SELECT COUNT(*) FROM affectation')), 'Affectations en base.');
    }

    #[Then('sur l\'import Float, :nombre affectation(s) est/sont enregistrée(s) pour la semaine du :semaine')]
    public function desAffectationsPourLaSemaine(int $nombre, string $semaine): void
    {
        Verifier::egal($nombre, $this->entier($this->connexion->fetchOne('SELECT COUNT(*) FROM affectation WHERE semaine = :s', ['s' => $semaine])), 'Affectations de la semaine ' . $semaine . '.');
    }

    #[Then('sur l\'import Float, une anomalie de type :type est enregistrée')]
    public function uneAnomalie(string $type): void
    {
        Verifier::egal([$type], $this->connexion->fetchFirstColumn('SELECT type FROM anomalie'), 'Anomalies enregistrées.');
    }

    #[Then('sur l\'import Float, Float a reçu les pages 1 et 2')]
    public function floatAReçuLesDeuxPages(): void
    {
        $pages = array_map(static fn(array $requete): string => (string) (parse_url($requete[1], \PHP_URL_QUERY) ?? ''), $this->requetes);
        Verifier::egal(2, \count($pages), 'Requêtes reçues par Float.');
        Verifier::vrai(str_contains($pages[0], 'page=1') && str_contains($pages[1], 'page=2'), 'Les pages 1 puis 2 sont lues : ' . implode(' | ', $pages));
    }

    #[Then('sur l\'import Float, toutes les requêtes reçues par Float sont des GET')]
    public function toutesSontDesGet(): void
    {
        Verifier::vrai([] !== $this->requetes, 'Float a reçu au moins une requête.');
        Verifier::egal([], array_values(array_filter($this->requetes, static fn(array $requete): bool => 'GET' !== $requete[0])), 'Requêtes autres que GET.');
    }

    #[Then('sur l\'import Float, la requête est refusée avant l\'envoi')]
    public function laRequeteEstRefusee(): void
    {
        Verifier::vrai(null !== $this->verbeRefuse, 'VerbeInterdit levée.');
    }

    #[Then('sur l\'import Float, aucune requête n\'a atteint Float')]
    public function aucuneRequete(): void
    {
        Verifier::egal([], $this->requetes, 'Requêtes reçues par le transport.');
        Verifier::vrai(!$this->verbeAtteintLeTransport, 'Le transport n\'a rien reçu.');
    }

    #[Then('sur l\'import Float, l\'écran Imports affiche le dernier import appliqué')]
    public function lEcranAfficheLeDernierImportApplique(): void
    {
        $carte = $this->carte();
        Verifier::vrai(str_contains($carte->text(), 'Dernier import appliqué'), 'La carte Float annonce « Dernier import appliqué ».');
        Verifier::egal(0, \count($carte->filter('[role=alert]')), 'Aucun bandeau d\'échec.');
    }

    #[Then('sur l\'import Float, l\'écran Imports affiche l\'échec de la source Float')]
    public function lEcranAfficheLEchec(): void
    {
        $carte = $this->carte();
        Verifier::vrai(str_contains($carte->text(), 'Dernier import rejeté'), 'La carte Float annonce « Dernier import rejeté ».');
        Verifier::vrai(str_contains($carte->filter('[role=alert]')->text(), 'Float'), 'Un bandeau role=alert nomme Float.');
        Verifier::vrai(str_contains($carte->text(), 'Relancer l’import Float'), 'Le bouton propose de relancer.');
    }

    #[Then('sur l\'import Float, l\'API de suivi donne la source :source et le statut :statut')]
    public function lApiDeSuivi(string $source, string $statut): void
    {
        $this->navigateur->appeler('GET', '/api/v1/imports/' . $this->importId);
        $suivi = $this->navigateur->reponseJson();
        Verifier::egal([$source, $statut], [$suivi['source'] ?? null, $suivi['statut'] ?? null], 'Source et statut de l\'API.');
    }

    #[Then('sur l\'import Float, le jeton n\'apparaît ni dans le journal ni à l\'écran')]
    public function leJetonNeFuitePas(): void
    {
        Verifier::vrai([] !== $this->journal || !$this->jetonRefuse, 'L\'échec est journalisé.');
        Verifier::vrai(!str_contains(implode("\n", $this->journal), self::JETON), 'Le jeton n\'est pas dans le journal.');
        foreach (['/imports', '/api/v1/imports/' . $this->importId] as $chemin) {
            $this->navigateur->appeler('GET', $chemin);
            Verifier::vrai(!str_contains((string) $this->navigateur->reponse()->getContent(), self::JETON), 'Le jeton n\'est pas dans ' . $chemin . '.');
        }
    }

    private function messageEnFile(): ImporterLot
    {
        $transport = $this->navigateur->client()->getContainer()->get('test.messenger.transport.async');
        \assert($transport instanceof InMemoryTransport);
        $messages = $transport->getSent();
        Verifier::egal(1, \count($messages), 'Messages en attente dans la file.');
        $message = $messages[0]->getMessage();
        \assert($message instanceof ImporterLot);

        return $message;
    }

    private function entier(mixed $valeur): int
    {
        return \is_int($valeur) || \is_string($valeur) ? (int) $valeur : throw new \LogicException('Entier attendu.');
    }

    private function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \LogicException('Texte attendu.');
    }

    private function carte(): Crawler
    {
        $this->navigateur->appeler('GET', '/imports');

        return $this->navigateur->client()->getCrawler()->filter('[data-source-float]');
    }

    private function adaptateur(): AdaptateurParSource
    {
        $float = new FloatHttpAffectations(new ClientGetSeulement($this->transportSimule()), self::JETON, 'contact@exemple.test');
        $journal = new class ($this->journal) extends AbstractLogger {
            /** @param list<string> $messages */
            public function __construct(private array &$messages) {}

            public function log(mixed $niveau, string|\Stringable $message, array $contexte = []): void
            {
                $this->messages[] = strtr((string) $message, array_map(static fn(mixed $v): string => \is_scalar($v) ? (string) $v : '', array_combine(array_map(static fn(string $k): string => '{' . $k . '}', array_keys($contexte)), $contexte)));
            }
        };

        return new AdaptateurParSource(new CsvSourceAdapter(), new FloatSourceAdapter($float, $this->horloge, $journal));
    }

    /** Float simulé : pages de 200 allocations, en-tête de pagination, 401 si le jeton est refusé ; chaque requête reçue est gardée. */
    private function transportSimule(): MockHttpClient
    {
        $reponse = function (string $methode, string $url): MockResponse {
            $this->requetes[] = [$methode, $url];
            if ($this->jetonRefuse) {
                return new MockResponse('{"message":"Unauthorized"}', ['http_code' => 401]);
            }
            parse_str((string) parse_url($url, \PHP_URL_QUERY), $requete);
            $page = max(1, (int) ($requete['page'] ?? 1));
            $pages = max(1, (int) ceil(\count($this->allocations) / 200));

            return new MockResponse(
                json_encode(\array_slice($this->allocations, ($page - 1) * 200, 200), \JSON_THROW_ON_ERROR),
                ['response_headers' => ['x-pagination-page-count' => (string) $pages]],
            );
        };

        return new MockHttpClient($reponse, 'https://api.float.test/v3/');
    }

    /** @return array<string, mixed> au format de l'API Float (AllocationsFloatJson) : une journée de 8 h */
    private function allocation(string $id, string $personne, string $projet, string $jour = '2027-01-04'): array
    {
        return ['allocation_id' => $id, 'people_id' => $personne, 'project_id' => $projet, 'start_date' => $jour, 'end_date' => $jour, 'hours' => 8, 'status' => 2];
    }
}
