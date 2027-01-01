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
use App\Projet\Application\Echeancier\RecalculerEcheancesHandler;
use App\Shared\Domain\Horloge;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\CasMarges;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;

// Étapes de US-009 : échéancier de la fiche projet, alerte « échéance non facturée », import d'échéances et parité écran/API.
// Toutes les phrases commencent par « sur l'échéancier » : elles ne se confondent pas avec celles des autres écrans.
final class EcheancierContext implements Context
{
    private const array STATUTS = ['encaissée' => 'encaissee', 'facturée' => 'facturee', 'à facturer' => 'a_facturer', 'prévue' => 'prevue'];

    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    /** @var array<string, string> identifiant de l'échéance par projet et libellé */
    private array $echeances = [];
    /** @var array<string, mixed> */
    private array $api = [];
    private ?int $statutApi = null;
    private ?Import $import = null;
    /** La fiche telle qu'elle a été ouverte : l'appel de l'API qui suit remplace la dernière réponse du navigateur. */
    private ?Crawler $fiche = null;

    public function __construct(
        private readonly Navigateur $navigateur,
        private readonly Connection $connexion,
        private readonly ImporterLotHandler $importer,
        private readonly ImportRepository $imports,
        private readonly SourceRepository $sources,
        private readonly StockageFichiers $stockage,
        private readonly Horloge $horloge,
        private readonly RecalculerEcheancesHandler $recalculer,
    ) {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur l\'échéancier, le projet :nom de :chef valorisé à :personnes personnes')]
    public function leProjetEstValorise(string $nom, string $chef, int $personnes): void
    {
        [$this->projets[$nom]] = (new CasMarges($this->base))->avecPersonnes($personnes, $chef);
    }

    #[Given('sur l\'échéancier, le projet :nom de :chef existe')]
    public function leProjetExiste(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
    }

    #[Given('sur l\'échéancier, le projet :nom a l\'échéance :libelle de :montant € prévue à :jour, :statut')]
    public function leProjetAUneEcheance(string $nom, string $libelle, string $montant, string $jour, string $statut): void
    {
        $code = self::STATUTS[$statut] ?? throw new \LogicException('Statut inconnu : ' . $statut);
        $facturation = \in_array($code, ['facturee', 'encaissee'], true) ? self::jour('-1 day') : null;
        $this->echeances[$nom . '/' . $libelle] = $this->base->ajouterEcheance($this->projet($nom), $libelle, self::jourRelatif($jour), $montant, $code, $facturation);
        $this->recalculerAlertes($nom);
    }

    #[When('sur l\'échéancier, l\'échéance :libelle du projet :nom est reportée à :jour')]
    public function lEcheanceEstReportee(string $libelle, string $nom, string $jour): void
    {
        $this->connexion->update('echeance', ['date_prevue' => self::jourRelatif($jour)], ['id' => $this->echeance($nom, $libelle)]);
        $this->recalculerAlertes($nom);
    }

    #[When('sur l\'échéancier, l\'échéance :libelle du projet :nom est facturée')]
    public function lEcheanceEstFacturee(string $libelle, string $nom): void
    {
        $this->connexion->update('echeance', ['statut' => 'facturee', 'date_facturation' => self::jour('-1 day')], ['id' => $this->echeance($nom, $libelle)]);
        $this->recalculerAlertes($nom);
    }

    /** Le moteur d'alertes recalcule après une saisie ou un import ; la lecture de l'échéancier, elle, n'écrit rien. */
    private function recalculerAlertes(string $nom): void
    {
        ($this->recalculer)($this->projet($nom));
    }

    // US-040 : l'échéancier complet a son sous-écran ; la fiche n'en garde qu'un résumé.
    #[When('sur l\'échéancier, j\'ouvre l\'échéancier complet du projet :nom')]
    public function jOuvreLEcheancierComplet(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom) . '/echeancier');
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut du sous-écran de l\'échéancier.');
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[When('sur l\'échéancier, j\'ouvre la fiche du projet :nom')]
    public function jOuvreLaFiche(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom));
        Verifier::egal(200, $this->navigateur->reponse()->getStatusCode(), 'Statut de la fiche.');
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[When('sur l\'échéancier, j\'appelle l\'API du projet :nom')]
    public function jAppelleLApi(string $nom): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->projet($nom) . '/echeances');
        $this->statutApi = $this->navigateur->reponse()->getStatusCode();
        $this->api = 200 === $this->statutApi ? $this->navigateur->reponseJson() : [];
    }

    #[When('sur l\'échéancier, j\'importe pour le projet :nom le fichier d\'échéances suivant :')]
    public function jImporteLeFichier(string $nom, TableNode $table): void
    {
        $cleProjet = $this->connexion->fetchOne('SELECT cle_source FROM projet WHERE id = :id', ['id' => $this->projet($nom)]);
        $contenu = implode(';', array_merge(['projet'], $table->getRow(0))) . "\n";
        foreach (\array_slice($table->getRows(), 1) as $ligne) {
            $contenu .= implode(';', array_merge([\is_string($cleProjet) ? $cleProjet : ''], $ligne)) . "\n";
        }
        $temporaire = tempnam(sys_get_temp_dir(), 'ech') ?: throw new \RuntimeException('Fichier temporaire impossible.');
        file_put_contents($temporaire, $contenu);

        $source = $this->sources->parCode('test') ?? throw new \RuntimeException('Source de test absente.');
        $this->import = Import::recevoir($this->imports->prochaineIdentite(), $source, TypeObjet::Echeances, $this->horloge->maintenant());
        $this->imports->enregistrer($this->import);
        ($this->importer)(new ImporterLot($this->import->id, $this->stockage->conserver($temporaire)));
    }

    #[Then('sur l\'échéancier, la fiche liste :nombre échéances avec une date, un montant et un statut en toutes lettres')]
    public function laFicheListe(int $nombre): void
    {
        $lignes = $this->page()->filter('[data-echeancier] tr[data-echeance]');
        Verifier::egal($nombre, \count($lignes), 'Échéances listées.');
        foreach ($lignes as $ligne) {
            $ligne = new Crawler($ligne);
            Verifier::vrai(1 === preg_match('#^\d{2}/\d{2}/\d{4}$#', trim($ligne->filter('[data-echeance-date]')->text())), 'La date est jj/mm/aaaa.');
            Verifier::vrai(1 === preg_match('/^[\d\x{A0} ]+\x{A0}€$/u', trim($ligne->filter('[data-echeance-montant]')->text())), 'Le montant est en euros, sans centimes.');
            Verifier::vrai('' !== trim($ligne->filter('[data-echeance-statut]')->text()), 'Le statut est dit en toutes lettres.');
        }
    }

    #[Then('sur l\'échéancier, l\'échéance :libelle est :statut')]
    public function lEcheanceEst(string $libelle, string $statut): void
    {
        $ligne = $this->page()->filter('[data-echeancier] tr[data-echeance]')->reduce(static fn(Crawler $n): bool => $libelle === trim($n->filter('th')->text()));
        Verifier::egal(1, \count($ligne), 'L\'échéance « ' . $libelle . ' » existe.');
        Verifier::egal($statut, trim($ligne->filter('[data-echeance-statut]')->text()), 'Statut de ' . $libelle . '.');
    }

    #[Then('sur l\'échéancier, aucune alerte n\'est affichée')]
    public function aucuneAlerte(): void
    {
        Verifier::egal(0, \count($this->page()->filter('[data-alerte-echeance]')), 'Alertes affichées.');
    }

    #[Then('sur l\'échéancier, une alerte :niveau « échéance non facturée » est affichée')]
    public function uneAlerteEstAffichee(string $niveau): void
    {
        $alerte = $this->page()->filter('[data-alerte-echeance]');
        Verifier::egal(1, \count($alerte), 'Alerte affichée.');
        Verifier::egal($niveau, $alerte->attr('data-niveau'), 'Niveau de l\'alerte.');
        Verifier::egal('status', $alerte->attr('role'), 'Rôle de l\'alerte (carte statique).');
    }

    #[Then('sur l\'échéancier, l\'alerte dit :texte')]
    public function lAlerteDit(string $texte): void
    {
        Verifier::vrai(str_contains(Verifier::texte($this->page()->filter('[data-alerte-echeance]')->text()), $texte), 'L\'alerte dit « ' . $texte . ' ».');
    }

    #[Then('sur l\'échéancier, :nombre alerte(s) ouverte(s) est/sont enregistrée(s)')]
    public function desAlertesOuvertes(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM alerte WHERE close_le IS NULL'), 'Alertes ouvertes.');
    }

    #[Then('sur l\'échéancier, :nombre alerte(s) close(s) est/sont enregistrée(s)')]
    public function desAlertesCloses(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM alerte WHERE close_le IS NOT NULL'), 'Alertes closes.');
    }

    #[Then('sur l\'échéancier, l\'import compte :nombre anomalie de type :type sur la ligne :ligne')]
    public function lImportCompteUneAnomalie(int $nombre, string $type, int $ligne): void
    {
        $anomalies = $this->connexion->fetchAllAssociative('SELECT type, ligne FROM anomalie');
        Verifier::egal([['type' => $type, 'ligne' => $ligne]], $anomalies, 'Anomalies de l\'import.');
        Verifier::egal(1, $nombre, 'Une seule anomalie attendue.');
    }

    #[Then('sur l\'échéancier, la base compte :nombre échéance(s)')]
    public function laBaseCompte(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM echeance'), 'Échéances en base.');
    }

    #[Then('sur l\'échéancier, l\'API répond :statut')]
    public function lApiRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statutApi, 'Statut de l\'API.');
    }

    #[Then('sur l\'échéancier, la fiche et l\'API donnent les mêmes échéances et la même alerte')]
    public function pariteEcranApi(): void
    {
        $echeances = $this->api['echeances'] ?? [];
        \assert(\is_array($echeances));
        $lignes = $this->page()->filter('[data-echeancier] tr[data-echeance]');
        Verifier::egal(\count($echeances), \count($lignes), 'Nombre d\'échéances.');
        foreach (array_values($echeances) as $position => $echeance) {
            \assert(\is_array($echeance));
            Verifier::egal($echeance['libelle'], trim($lignes->eq($position)->filter('th')->text()), 'Libellé.');
            Verifier::egal($echeance['statutLibelle'], trim($lignes->eq($position)->filter('[data-echeance-statut]')->text()), 'Statut.');
        }
        $alerte = $this->api['alerte'] ?? null;
        $affichee = $this->page()->filter('[data-alerte-echeance]');
        Verifier::egal(\is_array($alerte) ? $alerte['niveau'] : null, \count($affichee) > 0 ? $affichee->attr('data-niveau') : null, 'Niveau de l\'alerte.');
    }

    #[Then('sur l\'échéancier, le motif du masquage est affiché sans aucun euro')]
    public function leMotifEstAffiche(): void
    {
        Verifier::egal(1, \count($this->page()->filter('[data-echeancier] [data-motif-masquage]')), 'Motif du masquage.');
        Verifier::vrai(!str_contains((string) $this->navigateur->reponse()->getContent(), '€'), 'Aucun euro dans la fiche masquée.');
    }

    private function page(): Crawler
    {
        return $this->fiche ?? throw new \LogicException('Ouvrez d\'abord la fiche du projet.');
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom);
    }

    private function echeance(string $nom, string $libelle): string
    {
        return $this->echeances[$nom . '/' . $libelle] ?? throw new \LogicException('Échéance inconnue : ' . $libelle);
    }

    /** « J-6 » : six jours avant aujourd'hui ; « J+20 » : dans vingt jours. */
    private static function jourRelatif(string $jour): string
    {
        if (1 !== preg_match('/^J([+-]\d+)$/', $jour, $parties)) {
            throw new \LogicException('Jour relatif attendu (J-6, J+20) : ' . $jour);
        }

        return self::jour($parties[1] . ' days');
    }

    private static function jour(string $decalage): string
    {
        return (HorlogeFigee::relatif('today ' . $decalage))->format('Y-m-d');
    }
}
