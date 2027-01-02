<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Projet\Infrastructure\Ia\AssistantRedactionSimule;
use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Uid\Uuid;

// Étapes de US-070 : préparation du point CP / DP par l'écran (Live Component) et par l'API, sur l'adaptateur d'IA simulé.
final class PreparationPointContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    /** @var array<string, list<string>> identifiants des notes et des risques, par projet */
    private array $sources = [];
    private ?Crawler $ecran = null;
    /** @var list<string> */
    private array $textesApi = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[BeforeScenario]
    public function viderLeJournal(): void
    {
        $this->connexion->executeStatement('DELETE FROM appel_ia');
    }

    #[AfterScenario]
    public function retablirLaFonction(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
    }

    #[Given('sur la préparation du point, la fonction est activée')]
    public function laFonctionEstActivee(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
    }

    #[Given('sur la préparation du point, la fonction est coupée')]
    public function laFonctionEstCoupee(): void
    {
        $_SERVER['IA_ACTIVE'] = '0';
    }

    #[Given('sur la préparation du point, un projet :nom de :chef avec :notes notes et :risques risques')]
    public function unProjet(string $nom, string $chef, int $notes, int $risques): void
    {
        $projet = $this->base->creerProjet($chef, '94500', '135');
        $this->projets[$nom] = $projet;
        $this->sources[$nom] = [];
        for ($i = 1; $i <= $notes; ++$i) {
            $id = Uuid::v7()->toRfc4122();
            $this->connexion->insert('note', ['id' => $id, 'projet_id' => $projet, 'type' => 1 === $i ? 'decision' : 'note', 'contenu' => 'Note numéro ' . $i, 'auteur' => $chef, 'cree_le' => '2026-12-10T09:00:00+01:00']);
            $this->sources[$nom][] = $id;
        }
        for ($i = 1; $i <= $risques; ++$i) {
            $this->sources[$nom][] = $this->base->ajouterRisque($projet, 'Risque numéro ' . $i, '2027-02-0' . $i);
        }
    }

    #[Given('sur la préparation du point, :nombre appels d\'IA ont déjà été faits aujourd\'hui par :profil')]
    public function desAppelsDejaFaits(int $nombre, string $profil): void
    {
        for ($i = 0; $i < $nombre; ++$i) {
            $this->connexion->insert('appel_ia', ['id' => Uuid::v7()->toRfc4122(), 'profil' => $profil, 'appele_le' => HorlogeFigee::instant()->format('c'), 'taille_entree' => 10, 'duree_ms' => 1, 'resultat' => 'ok']);
        }
    }

    #[When('sur la préparation du point, j\'ouvre l\'écran du projet :nom')]
    public function jOuvreLEcran(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom) . '/preparation-point');
        $this->ecran = $this->navigateur->client()->getCrawler();
    }

    #[When('sur la préparation du point, je demande la préparation à l\'écran')]
    public function jeDemandeALEcran(): void
    {
        $this->live('preparer', []);
    }

    #[When('sur la préparation du point, je retiens seulement les 2 premiers éléments et je valide')]
    public function jeRetiensLesDeuxPremiers(): void
    {
        $this->live('valider', ['retenus.0' => '1', 'retenus.1' => '1', 'retenus.2' => '0', 'retenus.3' => '0', 'retenus.4' => '0']);
    }

    #[When('sur la préparation du point, je valide à nouveau')]
    public function jeValideANouveau(): void
    {
        $this->live('valider', []);
    }

    #[When('sur la préparation du point, je demande la préparation par l\'API pour le projet :nom')]
    public function jeDemandeParLApi(string $nom): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projet($nom) . '/preparation-point', [], '{}');
    }

    #[When('sur la préparation du point, je note les textes proposés')]
    public function jeNoteLesTextes(): void
    {
        $this->textesApi = array_map(static fn(mixed $e): string => \is_array($e) && \is_string($e['texte'] ?? null) ? $e['texte'] : '', $this->elementsApi());
    }

    #[Then('sur la préparation du point, l\'écran affiche :nombre éléments marqués :etiquette')]
    public function lEcranAfficheDesElements(int $nombre, string $etiquette): void
    {
        Verifier::egal($nombre, \count($this->ecran()->filter('[data-element]')), 'Éléments affichés.');
        Verifier::vrai(str_contains($this->ecran()->filter('[data-proposition-etiquette]')->text(), $etiquette), 'Étiquette « ' . $etiquette . ' ».');
    }

    #[Then('sur la préparation du point, chaque élément a un lien vers une des :notes notes ou un des :risques risques du projet')]
    public function chaqueElementALeSonLien(int $notes, int $risques): void
    {
        $liens = $this->ecran()->filter('[data-element] a[data-source]')->each(static fn(Crawler $n): string => (string) $n->attr('href'));
        Verifier::egal(\count($this->ecran()->filter('[data-element]')), \count($liens), 'Un lien par élément.');
        $attendus = [];
        foreach (\array_slice($this->sources['Alpha'], 0, $notes) as $id) {
            $attendus[] = '/projets/' . $this->projet('Alpha') . '/notes#note-' . $id;
        }
        foreach (\array_slice($this->sources['Alpha'], $notes, $risques) as $id) {
            $attendus[] = '/projets/' . $this->projet('Alpha') . '#risque-' . $id;
        }
        foreach ($liens as $lien) {
            Verifier::vrai(\in_array($lien, $attendus, true), 'Le lien ' . $lien . ' vise une source du projet.');
        }
    }

    #[Then('sur la préparation du point, l\'écran porte la mention :mention')]
    public function lEcranPorteLaMention(string $mention): void
    {
        Verifier::vrai(str_contains($this->ecran()->filter('[data-simulation]')->text(), $mention), 'Mention « ' . $mention . ' ».');
    }

    #[Then('sur la préparation du point, les textes de l\'écran sont ceux de l\'API')]
    public function lesTextesSontCeuxDeLApi(): void
    {
        $textes = $this->ecran()->filter('[data-element] [data-element-texte]')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal($this->textesApi, $textes, 'Textes proposés.');
    }

    #[Then('sur la préparation du point, la sélection validée compte :nombre éléments')]
    public function laSelectionCompte(int $nombre): void
    {
        Verifier::egal($nombre, \count($this->ecran()->filter('[data-selection-validee] li')), 'Éléments de la sélection validée.');
    }

    #[Then('sur la préparation du point, une note :titre de :nombre éléments est publiée dans le fil du projet :nom')]
    public function uneNoteEstPubliee(string $titre, int $nombre, string $nom): void
    {
        $contenu = $this->contenuOrdreDuJour($titre, $nom);
        Verifier::egal([1, $nombre], [\count($contenu), substr_count($contenu[0] ?? '', "\n- ")], 'Note publiée et ses éléments.');
    }

    #[Then('sur la préparation du point, l\'écran confirme :message avec un lien vers la note')]
    public function lEcranConfirme(string $message): void
    {
        $bloc = $this->ecran()->filter('[data-ordre-enregistre]');
        Verifier::vrai(str_contains($bloc->text(), $message), 'Confirmation « ' . $message . ' ».');
        Verifier::vrai(1 === preg_match('~/notes#note-[0-9a-f-]+$~', (string) $bloc->filter('a')->attr('href')), 'Lien vers la note.');
    }

    #[Then('sur la préparation du point, le fil du projet :nom compte :nombre note :titre')]
    public function leFilCompte(string $nom, int $nombre, string $titre): void
    {
        Verifier::egal($nombre, \count($this->contenuOrdreDuJour($titre, $nom)), 'Notes « ' . $titre . ' ».');
    }

    #[Then('sur la préparation du point, la réponse est une simulation')]
    public function laReponseEstUneSimulation(): void
    {
        $corps = $this->navigateur->reponseJson();
        Verifier::egal([true, 'Proposition de l\'IA, non validée'], [$corps['simulation'] ?? null, $corps['libelle'] ?? null], 'Réponse de simulation.');
    }

    #[Then('sur la préparation du point, le fournisseur est l\'adaptateur simulé')]
    public function leFournisseurEstSimule(): void
    {
        Verifier::vrai(null !== $this->navigateur->client()->getContainer()->get(AssistantRedactionSimule::class)->derniereConsignePreparation, 'La simulation a reçu la consigne.');
    }

    #[Then('sur la préparation du point, le bouton est grisé et l\'écran explique que la fonction n\'est pas activée')]
    public function leBoutonEstGriseFonctionCoupee(): void
    {
        $this->boutonGrise();
        Verifier::vrai(str_contains($this->ecran()->filter('[data-preparation-desactivee]')->text(), 'n’est pas activée'), 'Explication de la fonction coupée.');
    }

    #[Then('sur la préparation du point, le bouton est grisé et l\'écran annonce le plafond quotidien')]
    public function leBoutonEstGrisePlafond(): void
    {
        $this->boutonGrise();
        Verifier::vrai(str_contains($this->ecran()->filter('[data-preparation-plafond]')->text(), 'Plafond quotidien atteint'), 'Plafond annoncé.');
    }

    #[Then('sur la préparation du point, l\'écran dit qu\'il n\'y a rien à préparer')]
    public function lEcranDitRienAPreparer(): void
    {
        Verifier::egal(1, \count($this->ecran()->filter('[data-preparation-vide]')), 'État « aucune matière ».');
        Verifier::egal(0, \count($this->ecran()->filter('[data-element]')), 'Aucun élément.');
    }

    #[Then('sur la préparation du point, aucun appel d\'IA n\'est journalisé')]
    public function aucunAppelJournalise(): void
    {
        $this->desAppelsJournalises(0);
    }

    #[Then('sur la préparation du point, :nombre appel(s) d\'IA est/sont journalisé(s)')]
    public function desAppelsJournalises(int $nombre): void
    {
        $appels = $this->connexion->fetchOne('SELECT COUNT(*) FROM appel_ia');
        Verifier::egal($nombre, \is_int($appels) || \is_string($appels) ? (int) $appels : -1, 'Appels d\'IA journalisés.');
    }

    private function boutonGrise(): void
    {
        Verifier::egal(1, \count($this->ecran()->filter('button[data-preparer-point][aria-disabled="true"]')), 'Bouton grisé.');
        Verifier::egal(0, \count($this->ecran()->filter('button[data-preparer-point][data-action]')), 'Le bouton grisé ne déclenche aucune action.');
    }

    /** @return list<mixed> */
    private function elementsApi(): array
    {
        $elements = $this->navigateur->reponseJson()['elements'] ?? null;

        return \is_array($elements) ? array_values($elements) : throw new \LogicException('Éléments attendus dans la réponse de l\'API.');
    }

    /** @param array<string, string> $modifies */
    private function live(string $action, array $modifies): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->ecran(), $action, $modifies, 'PreparationPoint');
        $this->ecran = new Crawler((string) $this->navigateur->reponse()->getContent());
    }

    /** @return list<string> */
    private function contenuOrdreDuJour(string $titre, string $nom): array
    {
        /** @var list<string> $contenus */
        $contenus = $this->connexion->fetchFirstColumn('SELECT contenu FROM note WHERE projet_id = :p AND contenu LIKE :t', ['p' => $this->projet($nom), 't' => $titre . '%']);

        return $contenus;
    }

    private function ecran(): Crawler
    {
        return $this->ecran ?? throw new \LogicException('Aucun écran ouvert.');
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom);
    }
}
