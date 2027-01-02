<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Tests\Support\HorlogeFigee;
use App\Tests\Support\Projet\BaseProjets;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Doctrine\DBAL\Connection;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Uid\Uuid;

// Étapes de US-066 : écarts de la démonstration du sprint 8. Les phrases commencent par « sur le dashboard Projets » (P majuscule) : elles ne se confondent pas avec celles de DashboardProjetsContext.
final class EcartsDemoSprint8Context implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    private int $compteur = 0;
    private string $noteId = '';
    private string $projetId = '';

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur le dashboard Projets, :nombre projets ont une dérive et une marge calculables')]
    public function desProjetsCalculables(int $nombre): void
    {
        for ($i = 0; $i < $nombre; ++$i) {
            $this->projetAvecTemps('40', '50');
        }
    }

    #[Given('sur le dashboard Projets, :nombre projets n\'ont aucun reste à faire saisi')]
    public function desProjetsSansReste(int $nombre): void
    {
        for ($i = 0; $i < $nombre; ++$i) {
            $this->projetAvecTemps('40', null);
        }
    }

    #[Given('sur le dashboard Projets, un projet :nom de :chef')]
    public function unProjet(string $nom, string $chef): void
    {
        $this->projetId = $this->base->creerProjet($chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $this->projetId]);
        $this->projets[$nom] = $this->projetId;
    }

    #[Given('sur le dashboard Projets, une note d\'action :contenu écrite le :creation est échue depuis :retard jours')]
    public function uneActionEchue(string $contenu, string $creation, int $retard): void
    {
        $cree = \DateTimeImmutable::createFromFormat('!d/m/Y', $creation) ?: throw new \LogicException('Date attendue : jj/mm/aaaa.');
        $this->noteId = Uuid::v7()->toRfc4122();
        $this->connexion->insert('note', [
            'id' => $this->noteId, 'projet_id' => $this->projetId, 'type' => 'action', 'contenu' => $contenu, 'auteur' => 'camille-cp',
            'cree_le' => $cree->format('Y-m-d\T09:00:00P'), 'responsable' => 'camille-cp', 'echeance' => HorlogeFigee::jour('-' . $retard . ' days'),
        ]);
    }

    #[When('sur le dashboard Projets, j\'ouvre l\'écran Temps de :nom')]
    public function jOuvreLeTemps(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . ($this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom)) . '/temps');
    }

    #[When('sur le dashboard Projets, j\'ouvre l\'accueil du chef de projet')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
    }

    #[Then('sur le dashboard Projets, le message « Filtre ignoré » cite :libelles')]
    public function leMessageCite(string $libelles): void
    {
        $texte = $this->message();
        Verifier::vrai(str_contains($texte, $libelles), 'Le message cite « ' . $libelles . ' » : ' . $texte);
    }

    #[Then('sur le dashboard Projets, le message « Filtre ignoré » ne cite ni :a ni :b')]
    public function leMessageNeCitePas(string $a, string $b): void
    {
        $texte = $this->message();
        Verifier::vrai(!str_contains($texte, $a) && !str_contains($texte, $b), 'Aucun code technique dans le message : ' . $texte);
    }

    #[Then('sur le dashboard Projets, la légende du nuage dit :texte')]
    public function laLegendeDit(string $texte): void
    {
        $legende = $this->page()->filter('[data-nuage-legende]');
        Verifier::egal(1, \count($legende), 'Légende du nuage.');
        Verifier::vrai(str_contains($legende->text(), $texte), 'La légende dit « ' . $texte . ' » : ' . $legende->text());
    }

    #[Then('sur le dashboard Projets, la liste sous le nuage nomme :nombre projets absents avec la raison :raison')]
    public function laListeNommeLesAbsents(int $nombre, string $raison): void
    {
        $absents = $this->page()->filter('[data-hors-nuage] [data-hors-nuage-projet]');
        Verifier::egal($nombre, \count($absents), 'Projets absents listés.');
        foreach ($absents as $absent) {
            Verifier::vrai(str_contains($absent->textContent, $raison), 'Chaque absent dit sa raison : ' . $absent->textContent);
        }
        Verifier::vrai(str_contains($this->page()->filter('[data-hors-nuage]')->text(), $nombre . ' projets sans marge ou sans dérive connue'), 'La légende des absents les compte.');
    }

    #[Then('sur le dashboard Projets, aucune liste de projets absents du nuage n\'est affichée')]
    public function aucuneListe(): void
    {
        Verifier::egal(0, \count($this->page()->filter('[data-hors-nuage]')), 'Aucune liste des absents.');
        Verifier::egal(0, \count($this->page()->filter('[data-nuage-legende]')), 'Aucune légende chiffrée du nuage.');
        Verifier::egal(1, \count($this->page()->filter('[data-dashboard-graphique=nuage][data-dashboard-masque]')), 'Le nuage dit que la marge est masquée.');
    }

    #[Then('sur le dashboard Projets, l\'API donne :nombre projets hors nuage')]
    public function lApiDonne(int $nombre): void
    {
        $this->navigateur->appeler('GET', '/api/v1/bu/projets');
        $horsNuage = $this->navigateur->reponseJson()['horsNuage'] ?? null;
        \assert(\is_array($horsNuage));
        Verifier::egal($nombre, \count($horsNuage), 'Projets hors nuage de l\'API.');
    }

    #[Then('sur le dashboard Projets, chaque cellule « Marge finale » est un bloc qui ne se coupe pas')]
    public function chaqueCelluleEstUnBloc(): void
    {
        $cellules = $this->page()->filter('td[data-label="Marge finale"]');
        Verifier::vrai(\count($cellules) >= 1, 'Le tableau a des cellules « Marge finale ».');
        foreach ($cellules as $cellule) {
            Verifier::egal(1, (new Crawler($cellule))->filter('.marge')->count(), 'La cellule enveloppe sa valeur dans .marge (white-space: nowrap).');
        }
    }

    #[Then('sur le dashboard Projets, les choix :libelles sont dans un même groupe')]
    public function lesChoixSontGroupes(string $libelles): void
    {
        $attendus = explode(', ', $libelles);
        $groupes = $this->page()->filter('fieldset.temps__decoupage .demande__puces');
        Verifier::egal(1, \count($groupes), 'Un seul groupe de choix de découpage.');
        Verifier::egal($attendus, $groupes->filter('.puce')->each(static fn(Crawler $n): string => trim($n->text())), 'Les trois choix, dans l\'ordre, dans le même groupe.');
    }

    #[Then('sur le dashboard Projets, l\'action échue dit :texte')]
    public function lActionDit(string $texte): void
    {
        $action = $this->page()->filter('[data-a-faire-action]');
        Verifier::egal(1, \count($action), 'Une action échue.');
        Verifier::vrai(str_contains((string) preg_replace('/\s+/u', ' ', $action->text()), $texte), 'L\'action dit « ' . $texte . ' » : ' . $action->text());
    }

    #[Then('sur le dashboard Projets, l\'action échue ouvre le fil de notes à cette note')]
    public function lActionOuvreLaNote(): void
    {
        $lien = $this->page()->filter('[data-a-faire-action] a');
        Verifier::egal('/projets/' . $this->projetId . '/notes#note-' . $this->noteId, $lien->attr('href'), 'Le lien vise la note d\'origine, pas la fiche.');
        $this->navigateur->appeler('GET', '/projets/' . $this->projetId . '/notes');
    }

    #[Then('sur le dashboard Projets, le fil de notes contient la note :contenu')]
    public function leFilContientLaNote(string $contenu): void
    {
        $note = $this->page()->filter('#note-' . $this->noteId);
        Verifier::egal(1, \count($note), 'L\'ancre de la note existe dans le fil.');
        Verifier::vrai(str_contains($note->text(), $contenu), 'La note porte son contenu : ' . $note->text());
    }

    #[Then('sur le dashboard Projets, l\'API de l\'accueil donne la note d\'origine de l\'action échue')]
    public function lApiDonneLaNote(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/accueil');
        $aFaire = $this->navigateur->reponseJson()['aFaire'] ?? null;
        \assert(\is_array($aFaire) && \is_array($aFaire['actionsEchues'] ?? null));
        $action = $aFaire['actionsEchues'][0] ?? null;
        \assert(\is_array($action));
        Verifier::egal([$this->noteId, '2026-12-12'], [$action['id'] ?? null, $action['creeLe'] ?? null], 'Note d\'origine et date de l\'action dans l\'API.');
    }

    private function projetAvecTemps(string $consomme, ?string $reste): void
    {
        if (false === $this->connexion->fetchOne("SELECT 1 FROM cout_profil WHERE profil_code = 'dev'")) {
            $this->base->definirCoutProfil('dev', '300');
        }
        ++$this->compteur;
        $projet = $this->base->creerProjet(montantContrat: '100000', coutPrevu: '60000');
        $this->connexion->update('projet', ['nom' => 'Projet ' . $this->compteur], ['id' => $projet]);
        $lot = $this->base->creerLot($projet, '100');
        $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $lot, HorlogeFigee::jour('-14 days'), $consomme);
        $this->connexion->insert('fait_quotidien_projet', ['projet_id' => $projet, 'jour' => HorlogeFigee::jour('-7 days'), 'consomme_jours' => $consomme, 'raf_jours' => $reste, 'statut_calcule' => 'complet', 'sante_calculee' => 'vert']);
    }

    private function message(): string
    {
        $message = $this->page()->filter('[data-filtre-inconnu]');
        Verifier::egal(1, \count($message), 'Le message « Filtre ignoré » est affiché.');

        return trim((string) preg_replace('/\s+/u', ' ', $message->text()));
    }

    private function page(): Crawler
    {
        return new Crawler($this->navigateur->reponse()->getContent() ?: '');
    }
}
