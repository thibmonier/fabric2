<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\Projet\BaseProjets;
use App\Tests\Support\Projet\ComposantLive;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Uid\Uuid;

// Étapes de US-014 : fil de notes (Live Component FilNotes, protocole HTTP réel) et API, sur la même base.
final class NotesContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    private string $courant = '';
    private ?Crawler $fiche = null;
    private string $contenuPublie = '';

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('un projet :nom de :chef pour le fil de notes')]
    public function unProjet(string $nom, string $chef): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef);
        $this->courant = $nom;
    }

    #[Given('sur le fil de notes, :nombre notes de constat')]
    public function desNotesDeConstat(int $nombre): void
    {
        for ($i = 1; $i <= $nombre; ++$i) {
            $this->inserer('note', 'Constat numéro ' . $i);
        }
    }

    #[Given('sur le fil de notes, une note :contenu')]
    public function uneNote(string $contenu): void
    {
        $this->inserer('note', $contenu);
    }

    #[Given('sur le fil de notes, une :type :contenu')]
    public function uneNoteDeType(string $type, string $contenu): void
    {
        $this->inserer($type, $contenu);
    }

    #[When('sur le fil de notes, je publie à l\'écran une :type :contenu')]
    public function jePublie(string $type, string $contenu): void
    {
        $this->contenuPublie = $contenu;
        $this->ouvrir();
        $this->appeler('publier', ['nouveauType' => $type, 'contenu' => $contenu]);
    }

    #[When('sur le fil de notes, je cherche :mot')]
    public function jeCherche(string $mot): void
    {
        $this->ouvrir();
        $this->appeler('', ['q' => $mot]);
    }

    #[When('sur le fil de notes, je filtre sur :type')]
    public function jeFiltre(string $type): void
    {
        $this->ouvrir();
        $this->appeler('', ['filtre' => $type]);
    }

    #[When('sur le fil de notes, j\'ouvre la fiche du projet :nom')]
    public function jOuvreLaFiche(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom));
    }

    #[When('sur le fil de notes, j\'appelle l\'API pour publier une :type :contenu')]
    public function jAppelleLApi(string $type, string $contenu): void
    {
        $this->publierParApi($this->courant, $type, $contenu);
    }

    #[When('sur le fil de notes, j\'appelle l\'API pour publier une :type :contenu sur le projet :nom')]
    public function jAppelleLApiSurLeProjet(string $type, string $contenu, string $nom): void
    {
        $this->publierParApi($nom, $type, $contenu);
    }

    #[Then('sur le fil de notes, la première note est une :type de :auteur datée du jour')]
    public function laPremiereNote(string $type, string $auteur): void
    {
        $note = $this->navigateur->client()->getCrawler()->filter('[data-note]')->first();
        Verifier::egal($type, $note->attr('data-note'), 'Type de la première note.');
        Verifier::vrai(str_contains($note->text(), $auteur), 'La note est attribuée à ' . $auteur . '.');
        Verifier::vrai(str_contains($note->text(), (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Paris')))->format('d/m')), 'La note est datée du jour.');
    }

    #[Then('sur le fil de notes, le contenu n\'apparaît dans aucun journal')]
    public function aucunJournal(): void
    {
        $dossier = \dirname(__DIR__, 2) . '/var/log';
        foreach (glob($dossier . '/*.log') ?: [] as $fichier) {
            Verifier::vrai(!str_contains((string) file_get_contents($fichier), $this->contenuPublie), 'Le contenu est absent de ' . basename($fichier) . '.');
        }
    }

    #[Then('sur le fil de notes, seules les notes suivantes sont listées : :contenus')]
    public function seulesLesNotes(string $contenus): void
    {
        $listees = $this->navigateur->client()->getCrawler()->filter('[data-note] [data-note-contenu]')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal(array_map('trim', explode(',', $contenus)), $listees, 'Notes listées.');
    }

    #[Then('sur le fil de notes, le champ contenu affiche un message et rien n\'est enregistré')]
    public function leChampAfficheUnMessage(): void
    {
        $champ = $this->navigateur->client()->getCrawler()->filter('textarea');
        Verifier::egal('true', $champ->attr('aria-invalid'), 'Champ invalide.');
        Verifier::vrai(\count($this->navigateur->client()->getCrawler()->filter('#' . $champ->attr('aria-describedby') . '[role=alert]')) > 0, 'Message lié au champ.');
        Verifier::egal(0, (int) $this->connexion->fetchOne('SELECT count(*) FROM note'), 'Aucune note enregistrée.');
    }

    #[Then('sur le fil de notes, les :nombre notes enregistrées sont identiques')]
    public function lesNotesSontIdentiques(int $nombre): void
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT projet_id, type, contenu, auteur, responsable, echeance FROM note');
        Verifier::egal($nombre, \count($lignes), 'Notes enregistrées.');
        Verifier::egal($lignes[0], $lignes[1], 'Note écran et note API.');
    }

    private function publierParApi(string $nom, string $type, string $contenu): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projet($nom) . '/notes', json: json_encode(['type' => $type, 'contenu' => $contenu], JSON_THROW_ON_ERROR));
    }

    private function inserer(string $type, string $contenu): void
    {
        $this->connexion->insert('note', ['id' => Uuid::v7()->toRfc4122(), 'projet_id' => $this->projet($this->courant), 'type' => $type, 'contenu' => $contenu, 'auteur' => 'camille-cp', 'cree_le' => (new \DateTimeImmutable())->format('c')]);
        usleep(2000);
    }

    private function ouvrir(): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($this->courant));
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    /** @param array<string, string> $modifies */
    private function appeler(string $action, array $modifies): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->fiche ?? throw new \LogicException('Aucune fiche ouverte.'), $action, $modifies, 'FilNotes');
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException(\sprintf('Projet « %s » inconnu du scénario.', $nom));
    }
}
