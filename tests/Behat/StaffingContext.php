<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Integration\Application\ImporterLot;
use App\Integration\Application\ImporterLotHandler;
use App\Integration\Domain\Import;
use App\Integration\Domain\ImportRepository;
use App\Integration\Domain\SourceRepository;
use App\Integration\Domain\StockageFichiers;
use App\Integration\Domain\TypeObjet;
use App\Shared\Domain\Horloge;
use App\Shared\Domain\LibelleProfil;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-010 : staffing prévu de la fiche projet, import des affectations et parité écran/API.
// Toutes les phrases commencent par « sur le staffing » : elles ne se confondent pas avec celles des autres écrans.
final class StaffingContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    /** @var array<string, string> */
    private array $personnes = [];
    /** @var array<string, mixed> */
    private array $api = [];
    private ?int $statutApi = null;
    private ?Crawler $fiche = null;

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly Connection $connexion,
        private readonly ImporterLotHandler $importer,
        private readonly ImportRepository $imports,
        private readonly SourceRepository $sources,
        private readonly StockageFichiers $stockage,
        private readonly Horloge $horloge,
    ) {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur le staffing, le projet :nom de :chef')]
    public function leProjetExiste(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
    }

    #[Given('sur le staffing, la personne :nom de profil :profil existe')]
    public function laPersonneExiste(string $nom, string $profil): void
    {
        $this->personnes[$nom] = $this->creerPersonne($nom, $profil);
    }

    #[Given('sur le staffing, :nom de profil :profil est affectée :a jours en semaine :sa et :b jours en semaine :sb, :nature')]
    #[Given('sur le staffing, :nom de profil :profil est affecté :a jours en semaine :sa et :b jours en semaine :sb, :nature')]
    public function lAffectationDeBase(string $nom, string $profil, string $a, int $sa, string $b, int $sb, string $nature): void
    {
        $this->personnes[$nom] ??= $this->creerPersonne($nom, $profil);
        $projet = $this->projets['Alpha'] ?? throw new \LogicException('Le projet Alpha est créé avant.');
        $this->base->ajouterAffectation($projet, $this->personnes[$nom], self::lundi($sa), $a, $nature);
        $this->base->ajouterAffectation($projet, $this->personnes[$nom], self::lundi($sb), $b, $nature);
    }

    #[Given('sur le staffing, :nom de profil :profil est affecté :jours jours en semaine :semaine, :nature')]
    public function uneAffectationAvecProfil(string $nom, string $profil, string $jours, int $semaine, string $nature): void
    {
        $this->personnes[$nom] ??= $this->creerPersonne($nom, $profil);
        $this->uneAffectation($nom, $jours, $semaine, $nature);
    }

    #[Given('sur le staffing, :nom est affectée :jours jours en semaine :semaine, :nature')]
    #[Given('sur le staffing, :nom est affecté :jours jours en semaine :semaine, :nature')]
    public function uneAffectation(string $nom, string $jours, int $semaine, string $nature): void
    {
        $this->base->ajouterAffectation($this->projets['Alpha'] ?? throw new \LogicException('Projet Alpha absent.'), $this->personne($nom), self::lundi($semaine), $jours, $nature);
    }

    #[Given('sur le staffing, :nom est absente :jours jours en semaine :semaine')]
    public function uneAbsence(string $nom, string $jours, int $semaine): void
    {
        $this->base->ajouterAbsence($this->personne($nom), self::lundi($semaine), $jours);
    }

    #[When('sur le staffing, j\'ouvre la fiche du projet :nom')]
    public function jOuvreLaFiche(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom) . '/staffing');
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut de la fiche.');
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le staffing, j\'appelle l\'API du projet :nom')]
    public function jAppelleLApi(string $nom): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->projet($nom) . '/staffing?semaines=8');
        $this->statutApi = $this->navigateur->reponse()->getStatusCode();
        $this->api = 200 === $this->statutApi ? $this->navigateur->reponseJson() : [];
    }

    /** `@Nom` désigne la clé source d'une personne ou d'un projet créé, `@S0` le lundi de la semaine courante. */
    #[When('sur le staffing, j\'importe le fichier d\'affectations suivant :')]
    public function jImporteLeFichier(TableNode $table): void
    {
        $contenu = implode(';', $table->getRow(0)) . "\n";
        foreach (\array_slice($table->getRows(), 1) as $ligne) {
            $contenu .= implode(';', array_map($this->resoudre(...), $ligne)) . "\n";
        }
        $temporaire = tempnam(sys_get_temp_dir(), 'aff') ?: throw new \RuntimeException('Fichier temporaire impossible.');
        file_put_contents($temporaire, $contenu);

        $source = $this->sources->parCode('test') ?? throw new \RuntimeException('Source de test absente.');
        $import = Import::recevoir($this->imports->prochaineIdentite(), $source, TypeObjet::Affectations, $this->horloge->maintenant());
        $this->imports->enregistrer($import);
        ($this->importer)(new ImporterLot($import->id, $this->stockage->conserver($temporaire)));
    }

    #[Then('sur le staffing, la fiche montre :nombre semaines')]
    public function laFicheMontre(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->page()->filter('[data-staffing] thead th[data-semaine]')), 'Semaines affichées.');
    }

    #[Then('sur le staffing, :nom a :texte en semaine :a et :texteB en semaine :b')]
    public function laPersonneADeuxCellules(string $nom, string $texte, int $a, string $texteB, int $b): void
    {
        $this->laPersonneA($nom, $texte, $a);
        $this->laPersonneA($nom, $texteB, $b);
    }

    #[Then('sur le staffing, :nom a :texte en semaine :semaine')]
    public function laPersonneA(string $nom, string $texte, int $semaine): void
    {
        $ligne = $this->page()->filter('[data-staffing] tr[data-personne]')->reduce(static fn(Crawler $n): bool => str_starts_with(trim($n->filter('th')->text()), $nom));
        Verifier::egal(1, \count($ligne), 'La ligne de ' . $nom . ' existe.');
        $cellule = $ligne->filter('td[data-cellule]')->eq($semaine);
        Verifier::egal($texte, trim(preg_replace('/\s+/u', ' ', $cellule->text()) ?? ''), 'Cellule de ' . $nom . ', semaine ' . $semaine . '.');
    }

    #[Then('sur le staffing, le profil :profil totalise :texte')]
    public function leProfilTotalise(string $profil, string $texte): void
    {
        $ligne = $this->page()->filter('[data-staffing-profils] tr[data-profil]')->reduce(static fn(Crawler $n): bool => LibelleProfil::de($profil) === trim($n->filter('th')->text()));
        Verifier::egal(1, \count($ligne), 'Le profil « ' . $profil . ' » existe, affiché par son libellé.');
        Verifier::egal($texte, trim($ligne->filter('[data-total-profil]')->text()), 'Total du profil ' . $profil . '.');
    }

    #[Then('sur le staffing, la semaine :semaine est signalée :texte')]
    public function laSemaineEstSignalee(int $semaine, string $texte): void
    {
        $cellule = $this->page()->filter('[data-staffing] tr[data-total-semaines] td')->eq($semaine);
        Verifier::egal($texte, trim($cellule->text()), 'Total de la semaine ' . $semaine . '.');
    }

    #[Then('sur le staffing, le bloc ne contient aucun motif d\'absence')]
    public function aucunMotif(): void
    {
        Verifier::vrai(!str_contains(mb_strtolower($this->page()->filter('[data-staffing]')->outerHtml()), 'motif'), 'Aucun motif dans le bloc.');
    }

    #[Then('sur le staffing, l\'import compte :nombre anomalie de type :type sur la ligne :ligne')]
    public function lImportCompteUneAnomalie(int $nombre, string $type, int $ligne): void
    {
        Verifier::egal([['type' => $type, 'ligne' => $ligne]], $this->connexion->fetchAllAssociative('SELECT type, ligne FROM anomalie'), 'Anomalies de l\'import.');
        Verifier::egal(1, $nombre, 'Une seule anomalie attendue.');
    }

    #[Then('sur le staffing, la base compte :nombre affectation(s)')]
    public function laBaseCompte(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM affectation'), 'Affectations en base.');
    }

    #[Then('sur le staffing, l\'API répond :statut')]
    public function lApiRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statutApi, 'Statut de l\'API.');
    }

    #[Then('sur le staffing, la fiche et l\'API donnent les mêmes personnes et les mêmes semaines')]
    public function pariteEcranApi(): void
    {
        $personnes = $this->api['personnes'] ?? [];
        $semaines = $this->api['semaines'] ?? [];
        \assert(\is_array($personnes) && \is_array($semaines));
        Verifier::egal(\count($personnes), \count($this->page()->filter('[data-staffing] tr[data-personne]')), 'Nombre de personnes.');
        Verifier::egal(\count($semaines), \count($this->page()->filter('[data-staffing] thead th[data-semaine]')), 'Nombre de semaines.');
        $premiere = $personnes[0] ?? null;
        \assert(\is_array($premiere));
        Verifier::egal(rtrim(rtrim(\is_string($premiere['totalAffecte'] ?? null) ? $premiere['totalAffecte'] : '', '0'), '.'), str_replace([',', ' j'], ['.', ''], trim($this->page()->filter('[data-total-personne]')->first()->text())), 'Total de la première personne.');
    }

    private function creerPersonne(string $nom, string $profil): string
    {
        $id = $this->base->creerCollaborateur($profil);
        $this->connexion->update('collaborateur', ['nom_affiche' => $nom], ['id' => $id]);

        return $id;
    }

    private function resoudre(string $valeur): string
    {
        if (!str_starts_with($valeur, '@')) {
            return $valeur;
        }
        $nom = substr($valeur, 1);
        if (1 === preg_match('/^S(\d+)$/', $nom, $parties)) {
            return self::lundi((int) $parties[1]);
        }
        $table = isset($this->projets[$nom]) ? 'projet' : 'collaborateur';
        $id = $this->projets[$nom] ?? $this->personne($nom);
        $cle = $this->connexion->fetchOne(\sprintf('SELECT cle_source FROM %s WHERE id = :id', $table), ['id' => $id]);

        return \is_string($cle) ? $cle : throw new \LogicException('Clé source introuvable pour ' . $nom);
    }

    private function page(): Crawler
    {
        return $this->fiche ?? throw new \LogicException('Ouvrez d\'abord la fiche du projet.');
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom);
    }

    private function personne(string $nom): string
    {
        return $this->personnes[$nom] ?? throw new \LogicException('Personne inconnue : ' . $nom);
    }

    private static function lundi(int $decalage): string
    {
        return (HorlogeFigee::relatif('monday this week'))->modify(\sprintf('+%d weeks', $decalage))->format('Y-m-d');
    }
}
