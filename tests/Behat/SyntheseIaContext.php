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

// Étapes de US-025 : proposition de synthèse du point par l'écran (Live Component) et par l'API, sur l'adaptateur d'IA simulé.
final class SyntheseIaContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    private ?Crawler $ecran = null;
    private string $texteApi = '';

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    // Le journal des appels n'est pas vidé par le chargement des profils : il repart de zéro à chaque scénario.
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

    #[Given('sur la synthèse du point, la fonction est activée')]
    public function laFonctionEstActivee(): void
    {
        $_SERVER['IA_ACTIVE'] = '1';
    }

    #[Given('sur la synthèse du point, la fonction est coupée')]
    public function laFonctionEstCoupee(): void
    {
        $_SERVER['IA_ACTIVE'] = '0';
    }

    #[Given('sur la synthèse du point, un projet :nom de :chef')]
    public function unProjet(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef, '94500', '135');
    }

    #[Given('sur la synthèse du point, le collaborateur :nom a travaillé sur le projet :projet')]
    public function unCollaborateur(string $nom, string $projet): void
    {
        // BaseProjets nomme « Collaborateur n » les collaborateurs qu'il crée ; le nom attendu est vérifié ici.
        $this->base->ajouterTemps($this->projet($projet), null, '2026-12-01', '1');
        Verifier::vrai(\in_array($nom, $this->connexion->fetchFirstColumn('SELECT nom_affiche FROM collaborateur'), true), 'Le collaborateur « ' . $nom . ' » existe.');
    }

    #[Given('sur la synthèse du point, :nombre synthèses ont déjà été demandées aujourd\'hui')]
    public function desSynthesesDejaDemandees(int $nombre): void
    {
        for ($i = 0; $i < $nombre; ++$i) {
            $this->connexion->insert('appel_ia', ['id' => Uuid::v7()->toRfc4122(), 'profil' => 'camille-cp', 'appele_le' => (HorlogeFigee::instant())->format('c'), 'taille_entree' => 10, 'duree_ms' => 1, 'resultat' => 'ok']);
        }
    }

    #[When('sur la synthèse du point, j\'ouvre l\'écran du projet :nom')]
    public function jOuvreLEcran(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom) . '/point-hebdomadaire');
        $this->ecran = $this->navigateur->client()->getCrawler();
    }

    #[When('sur la synthèse du point, je demande la synthèse à l\'écran')]
    public function jeDemandeALEcran(): void
    {
        $this->live('proposerSynthese', []);
    }

    #[When('sur la synthèse du point, j\'utilise la proposition en la corrigeant en :texte')]
    public function jUtiliseLaProposition(string $texte): void
    {
        $this->live('utiliserProposition', ['proposition' => $texte]);
    }

    #[When('sur la synthèse du point, je publie le point à l\'écran')]
    public function jePublie(): void
    {
        $this->live('publier', []);
    }

    #[When('sur la synthèse du point, je demande la synthèse par l\'API pour le projet :nom')]
    public function jeDemandeParLApi(string $nom): void
    {
        $this->demanderParLApi($nom, []);
    }

    #[When('sur la synthèse du point, je demande la synthèse par l\'API avec les notes :notes')]
    public function jeDemandeParLApiAvecDesNotes(string $notes): void
    {
        $this->demanderParLApi('Alpha', ['notes' => $notes]);
    }

    #[When('sur la synthèse du point, je note le texte proposé')]
    public function jeNoteLeTexte(): void
    {
        $this->texteApi = $this->texte($this->navigateur->reponseJson()['texte'] ?? null);
    }

    #[Then('sur la synthèse du point, l\'écran affiche une proposition marquée :etiquette')]
    public function lEcranAfficheUneProposition(string $etiquette): void
    {
        Verifier::vrai(str_contains($this->ecran()->filter('[data-proposition-etiquette]')->text(), $etiquette), 'Étiquette « ' . $etiquette . ' ».');
        Verifier::vrai(1 === \count($this->ecran()->filter('[data-utiliser-proposition]')) && 1 === \count($this->ecran()->filter('[data-ignorer-proposition]')), 'Utiliser et ignorer sont proposés.');
    }

    #[Then('sur la synthèse du point, la réponse est une proposition :libelle')]
    public function laReponseEstUneProposition(string $libelle): void
    {
        $corps = $this->navigateur->reponseJson();
        Verifier::egal(['proposition_a_valider', $libelle], [$corps['etat'] ?? null, $corps['libelle'] ?? null], 'Réponse de proposition.');
        Verifier::vrai('' !== ($corps['texte'] ?? ''), 'Le texte proposé n\'est pas vide.');
    }

    #[Then('sur la synthèse du point, le projet :nom compte :points point(s) et :appels appel(s) d\'IA')]
    public function leProjetCompte(string $nom, int $points, int $appels): void
    {
        Verifier::egal($points, $this->entier($this->connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo WHERE projet_id = :p', ['p' => $this->projet($nom)])), 'Points du projet.');
        Verifier::egal($appels, $this->entier($this->connexion->fetchOne('SELECT COUNT(*) FROM appel_ia')), 'Appels d\'IA journalisés.');
    }

    #[Then('sur la synthèse du point, le texte de l\'écran est celui de l\'API')]
    public function leTexteEstCeluiDeLApi(): void
    {
        Verifier::egal($this->texteApi, trim($this->ecran()->filter('textarea#proposition')->text()), 'Texte proposé.');
    }

    #[Then('sur la synthèse du point, la synthèse enregistrée du projet :nom est :texte saisie par :profil')]
    public function laSyntheseEnregistree(string $nom, string $texte, string $profil): void
    {
        $point = $this->connexion->fetchAssociative('SELECT synthese, saisi_par FROM point_hebdo WHERE projet_id = :p', ['p' => $this->projet($nom)]);
        Verifier::egal([$texte, $profil], [$point['synthese'] ?? null, $point['saisi_par'] ?? null], 'Synthèse enregistrée et auteur.');
    }

    #[Then('sur la synthèse du point, le texte envoyé au fournisseur contient :texte')]
    public function leTexteContient(string $texte): void
    {
        Verifier::vrai(str_contains($this->envoye(), $texte), 'Le texte envoyé contient « ' . $texte . ' » : ' . $this->envoye());
    }

    #[Then('sur la synthèse du point, le texte envoyé au fournisseur ne contient pas :texte')]
    public function leTexteNeContientPas(string $texte): void
    {
        Verifier::vrai(!str_contains($this->envoye(), $texte), 'Le texte envoyé ne contient pas « ' . $texte . ' » : ' . $this->envoye());
    }

    #[Then('sur la synthèse du point, le texte envoyé au fournisseur ne contient aucun chiffre hors code')]
    public function leTexteNeContientAucunChiffre(): void
    {
        Verifier::egal(0, preg_match('/\d/', str_replace('COL1', '', $this->envoye())), 'Chiffres dans le texte envoyé : ' . $this->envoye());
    }

    #[Then('sur la synthèse du point, l\'écran n\'a pas de bouton de proposition et dit que la fonction est désactivée')]
    public function lEcranSansBouton(): void
    {
        Verifier::egal(0, \count($this->ecran()->filter('[data-proposer-synthese]')), 'Bouton de proposition.');
        Verifier::vrai(str_contains($this->ecran()->filter('[data-synthese-desactivee]')->text(), 'désactivée'), 'Message de fonction désactivée.');
    }

    #[Then('sur la synthèse du point, l\'écran annonce le plafond et désactive le bouton')]
    public function lEcranAnnonceLePlafond(): void
    {
        Verifier::vrai(str_contains($this->ecran()->filter('[data-synthese-plafond]')->text(), 'Plafond atteint'), 'Plafond annoncé.');
        Verifier::egal(1, \count($this->ecran()->filter('[data-proposer-synthese][disabled]')), 'Bouton désactivé.');
    }

    #[Then('sur la synthèse du point, aucun appel d\'IA n\'est journalisé')]
    public function aucunAppelJournalise(): void
    {
        $this->desAppelsJournalises(0);
    }

    #[Then('sur la synthèse du point, :nombre appels d\'IA sont journalisés')]
    public function desAppelsJournalises(int $nombre): void
    {
        Verifier::egal($nombre, $this->entier($this->connexion->fetchOne('SELECT COUNT(*) FROM appel_ia')), 'Appels d\'IA journalisés.');
    }

    #[Then('sur la synthèse du point, rien n\'a été envoyé au fournisseur')]
    public function rienEnvoye(): void
    {
        Verifier::vrai(null === $this->assistant()->derniereConsigne, 'Aucune consigne n\'a atteint le fournisseur.');
    }

    /** @param array<string, string> $notes */
    private function demanderParLApi(string $nom, array $notes): void
    {
        $axes = array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable'], ['delais', 'perimetre_qualite', 'budget', 'relation_client']);
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projet($nom) . '/points-hebdo/synthese', [], json_encode($notes + ['statutGlobal' => 'vert', 'cotations' => $axes], \JSON_THROW_ON_ERROR));
    }

    /** @param array<string, string> $modifies */
    private function live(string $action, array $modifies): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->ecran(), $action, $modifies, 'PointHebdo');
        $this->ecran = new Crawler((string) $this->navigateur->reponse()->getContent());
    }

    private function envoye(): string
    {
        return ($this->assistant()->derniereConsigne ?? throw new \LogicException('Rien n\'a été envoyé.'))->donnees;
    }

    private function assistant(): AssistantRedactionSimule
    {
        return $this->navigateur->client()->getContainer()->get(AssistantRedactionSimule::class);
    }

    private function entier(mixed $valeur): int
    {
        return \is_int($valeur) || \is_string($valeur) ? (int) $valeur : throw new \LogicException('Entier attendu.');
    }

    private function texte(mixed $valeur): string
    {
        return \is_string($valeur) ? $valeur : throw new \LogicException('Texte attendu.');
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
