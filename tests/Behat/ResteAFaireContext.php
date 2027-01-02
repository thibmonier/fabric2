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

// Étapes de US-007 et US-033 : saisie du reste à faire par le Live Component (protocole HTTP réel) et par l'API.
final class ResteAFaireContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    /** @var array<string, string> */
    private array $lots = [];
    /** @var array<string, array<string, string>> identifiant des lots par libellé, par projet */
    private array $lotsParLibelle = [];
    private ?Crawler $fiche = null;
    private ?Crawler $cadre = null;
    /** @var list<string> */
    private array $horaires = [];
    /** La fiche telle qu'elle était avant la saisie (état du navigateur, avant le rafraîchissement par événement). */
    private ?Crawler $ficheAvant = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('un projet :nom de :chef avec un lot et :jours j consommés')]
    public function unProjetAvecUnLot(string $nom, string $chef, string $jours): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef, '94500', '135');
        $this->lots[$nom] = $this->base->creerLot($this->projets[$nom], '135', 'Lot unique');
        $this->base->ajouterTemps($this->projets[$nom], $this->lots[$nom], '2026-01-05', $jours);
        $this->profilsDuReferentiel();
    }

    #[Given('un projet :nom de :chef avec les lots :a, :b et :c')]
    public function unProjetAvecTroisLots(string $nom, string $chef, string $a, string $b, string $c): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef, '94500', '135');
        foreach ([$a, $b, $c] as $libelle) {
            $this->lotsParLibelle[$nom][$libelle] = $this->base->creerLot($this->projets[$nom], '45', $libelle);
        }
        $this->base->ajouterTemps($this->projets[$nom], $this->lotsParLibelle[$nom][$a], '2026-01-05', '98');
        $this->profilsDuReferentiel();
    }

    #[Given('le lot :libelle du projet :nom a un reste à faire de :jours j le :jour')]
    public function unLotAUnResteAFaireLe(string $libelle, string $nom, string $jours, string $jour): void
    {
        $this->base->ajouterResteAFaire($this->lotDe($nom, $libelle), str_replace(',', '.', $jours), $jour . 'T' . (0 === \count($this->horaires) ? '09' : '15') . ':00:00+01:00');
        $this->horaires[] = $jour;
    }

    #[When('je choisis le lot :libelle dans le sélecteur de la fiche du projet :nom')]
    public function jeChoisisLeLotSurLaFiche(string $libelle, string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom) . '/reste-a-faire');
        if (404 === $this->navigateur->reponse()->getStatusCode()) {
            return; // US-065 : projet hors périmètre, pas de sélecteur à piloter ; le scénario vérifie le statut.
        }
        $this->jeChoisisLeLotAvecLaFiche($libelle, $nom);
    }

    #[When('je choisis le lot :libelle dans le sélecteur')]
    public function jeChoisisLeLot(string $libelle): void
    {
        $lien = $this->fiche()->filter('[role=radiogroup] a[role=radio]')->reduce(static fn(Crawler $a): bool => $libelle === trim($a->text()));
        Verifier::vrai(1 === \count($lien), 'Le lot ' . $libelle . ' est dans le sélecteur.');
        // Comme Turbo : la requête du lien porte l'en-tête du cadre à recharger.
        $this->navigateur->client()->request('GET', 'https://localhost' . $lien->attr('href'), [], [], ['HTTPS' => 'on', 'HTTP_TURBO_FRAME' => 'historique-lot']);
        $this->cadre = $this->navigateur->client()->getCrawler();
    }

    #[Then('le sélecteur de lot est un groupe radio avec les lots :a, :b et :c')]
    public function leSelecteurEstUnGroupeRadio(string $a, string $b, string $c): void
    {
        $libelles = $this->fiche()->filter('turbo-frame#historique-lot [role=radiogroup] a[role=radio]')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal([$a, $b, $c], $libelles, 'Lots du sélecteur.');
        Verifier::vrai(\count($this->fiche()->filter('[role=radiogroup][aria-label]')) > 0, 'Le groupe radio est nommé.');
    }

    #[Then('seul le cadre d\'historique est renvoyé')]
    public function seulLeCadreEstRenvoye(): void
    {
        $contenu = (string) $this->navigateur->reponse()->getContent();
        Verifier::vrai(str_contains($contenu, '<turbo-frame id="historique-lot"'), 'La réponse contient le cadre.');
        Verifier::vrai(!str_contains($contenu, '<html') && !str_contains($contenu, 'coque'), 'Pas de page entière.');
    }

    #[Then('l\'historique affiche les lignes :a, :b')]
    public function lHistoriqueAfficheLesLignes(string $a, string $b): void
    {
        $lignes = $this->cadre()->filter('[data-historique] tbody tr')->each(static fn(Crawler $tr): string => implode(' | ', $tr->filter('th, td')->each(static fn(Crawler $c): string => trim((string) preg_replace('/\s+/u', ' ', $c->text())))));
        Verifier::egal([$a, $b], $lignes, 'Lignes de l\'historique.');
    }

    #[Then('le lot :libelle est coché dans le sélecteur')]
    public function leLotEstCoche(string $libelle): void
    {
        $coches = $this->cadre()->filter('[role=radio][aria-checked=true]')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal([$libelle], $coches, 'Lot coché.');
    }

    #[Then('la première ligne de l\'historique indique :texte')]
    public function laPremiereLigneIndique(string $texte): void
    {
        $ligne = (string) preg_replace('/\s+/u', ' ', $this->cadre()->filter('[data-historique] tbody tr')->first()->text());
        Verifier::vrai(str_contains($ligne, $texte), 'La première ligne indique « ' . $texte . ' » (obtenu « ' . $ligne . ' »).');
    }

    #[Given('le lot :libelle du projet :nom a un reste à faire de :jours j')]
    public function unLotAUnResteAFaire(string $libelle, string $nom, string $jours): void
    {
        $this->base->ajouterResteAFaire($this->lotDe($nom, $libelle), $jours);
    }

    #[When('je saisis à l\'écran un reste à faire de :jours j sur le lot du projet :nom')]
    public function jeSaisisALEcran(string $jours, string $nom): void
    {
        $this->saisirSur($this->lot($nom), $nom, $jours);
    }

    #[When('je saisis à l\'écran :jours j dans le champ du lot :libelle du projet :nom')]
    public function jeSaisisDansLeChampDuLot(string $jours, string $libelle, string $nom): void
    {
        $this->saisirSur($this->lotDe($nom, $libelle), $nom, $jours);
    }

    #[When('j\'appelle l\'API de saisie du reste à faire du projet :nom avec :jours j')]
    public function jAppelleLApi(string $nom, string $jours): void
    {
        $this->navigateur->appeler('POST', '/api/v1/lots/' . $this->lot($nom) . '/restes-a-faire', json: json_encode(['jours' => $jours, 'profil' => 'dev_back'], JSON_THROW_ON_ERROR));
    }

    #[When('j\'affiche la fiche du projet :nom')]
    public function jOuvreLaFiche(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom) . '/reste-a-faire');
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    #[Then('la saisie est historisée avec l\'auteur :auteur et une date')]
    public function laSaisieEstHistorisee(string $auteur): void
    {
        $ligne = $this->connexion->fetchAssociative('SELECT saisi_par, saisi_le FROM reste_a_faire');
        Verifier::vrai(\is_array($ligne), 'Une saisie est enregistrée.');
        Verifier::egal($auteur, \is_array($ligne) ? $ligne['saisi_par'] : null, 'Auteur de la saisie.');
        Verifier::vrai(\is_array($ligne) && \is_string($ligne['saisi_le']) && '' !== $ligne['saisi_le'], 'Date de la saisie.');
    }

    #[Then('la fiche du projet :nom affiche l\'atterrissage :valeur')]
    public function laFicheAfficheLAtterrissage(string $nom, string $valeur): void
    {
        $this->jOuvreLaFiche($nom);
        Verifier::egal($valeur, Verifier::texte(trim($this->fiche()->filter('[data-indicateur=atterrissage]')->text())), 'Atterrissage affiché.');
    }

    #[Then('l\'historique du lot affiche :a, :b, :c')]
    public function lHistoriqueAffiche(string $a, string $b, string $c): void
    {
        $valeurs = $this->fiche()->filter('[data-historique] [data-saisie-jours]')->each(static fn(Crawler $n): string => trim($n->text()));
        Verifier::egal([$a, $b, $c], $valeurs, 'Historique du lot.');
    }

    #[Then(':nombre saisie(s) est/sont conservée(s) sans écrasement')]
    public function desSaisiesSontConservees(int $nombre): void
    {
        Verifier::egal($nombre, $this->base->nombreRestesAFaire(), 'Saisies conservées.');
    }

    #[Then('les :nombre saisies enregistrées sont identiques')]
    public function lesSaisiesSontIdentiques(int $nombre): void
    {
        $lignes = $this->connexion->fetchAllAssociative('SELECT lot_id, profil_code, jours, commentaire, saisi_par FROM reste_a_faire');
        Verifier::egal($nombre, \count($lignes), 'Saisies enregistrées.');
        Verifier::egal($lignes[0], $lignes[1], 'Saisie écran et saisie API.');
    }

    #[Then('le champ du profil :libelle affiche un message d\'erreur')]
    public function leChampAfficheUnMessage(string $libelle): void
    {
        $profil = array_search($libelle, ['dev_back' => 'Dév. back', 'qa' => 'QA'], true);
        $entree = $this->fiche()->filter('input[data-profil="' . $profil . '"]');
        Verifier::egal('true', $entree->attr('aria-invalid'), 'Champ invalide.');
        Verifier::vrai(\count($this->fiche()->filter('#' . $entree->attr('aria-describedby'))) > 0, 'Message lié au champ.');
    }

    #[Then('le sélecteur de saisie propose les lots :a, :b et :c')]
    public function leSelecteurProposeLesLots(string $a, string $b, string $c): void
    {
        $options = $this->fiche()->filter('select#raf-lot option')->each(static fn(Crawler $o): string => trim($o->text()));
        Verifier::egal([$a, $b, $c], $options, 'Lots du sélecteur de saisie.');
    }

    #[Then('le formulaire de saisie montre une ligne par profil :a et :b, chacune avec un champ')]
    public function leFormulaireMontreLesProfils(string $a, string $b): void
    {
        $lignes = $this->fiche()->filter('li[data-profil]');
        Verifier::egal([$a, $b], $lignes->each(static fn(Crawler $l): string => trim($l->filter('strong')->text())), 'Profils du formulaire.');
        Verifier::egal(2, \count($this->fiche()->filter('li[data-profil] input[type=text]')), 'Un champ par profil.');
    }

    #[Then('le bouton « Enregistrer la ventilation » est unique')]
    public function leBoutonEstUnique(): void
    {
        $boutons = $this->fiche()->filter('button[data-enregistrer]');
        Verifier::egal(1, \count($boutons), 'Boutons Enregistrer.');
        Verifier::egal('Enregistrer la ventilation', trim($boutons->text()), 'Libellé du bouton.');
    }

    #[Then('le bandeau annonce :texte')]
    public function leBandeauAnnonce(string $texte): void
    {
        $bandeau = $this->fiche()->filter('[role=status]');
        Verifier::vrai(\count($bandeau) > 0 && str_contains(trim((string) preg_replace('/\s+/u', ' ', $bandeau->first()->text())), $texte), 'Le bandeau role=status annonce « ' . $texte . ' ».');
    }

    #[Then('le total du lot est :valeur')]
    public function leTotalDuLotEst(string $valeur): void
    {
        Verifier::egal($valeur, trim($this->fiche()->filter('[data-total-lot]')->text()), 'Total du lot.');
    }

    #[Then('les cartes KPI sont rafraîchies sans rechargement et affichent l\'atterrissage :valeur')]
    public function lesCartesSontRafraichies(string $valeur): void
    {
        $evenements = (string) $this->fiche()->filter('[data-live-name-value=SaisieResteAFaire]')->attr('data-live-events-to-emit-value');
        Verifier::vrai(str_contains($evenements, 'resteAFaireEnregistre'), 'La saisie émet l\'événement qui rafraîchit les cartes.');
        $client = $this->navigateur->client();
        ComposantLive::appeler($client, $this->ficheAvant ?? throw new \LogicException('Aucune saisie faite.'), 'rafraichir', [], 'FicheIndicateurs');
        Verifier::egal($valeur, Verifier::texte(trim($client->getCrawler()->filter('[data-indicateur=atterrissage]')->text())), 'Atterrissage des cartes rafraîchies.');
    }

    /** Le référentiel des profils se lit sur les collaborateurs facturables : deux profils suffisent aux scénarios de saisie. */
    private function profilsDuReferentiel(): void
    {
        $this->base->creerCollaborateur('dev_back');
        $this->base->creerCollaborateur('qa');
    }

    /** La saisie à l'écran se fait par profil : les scénarios de lot entier saisissent le profil « Dév. back ». */
    private function saisirSur(string $lot, string $nom, string $jours): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom) . '/reste-a-faire');
        $this->ficheAvant = $this->navigateur->client()->getCrawler();
        ComposantLive::appeler($this->navigateur->client(), $this->ficheAvant, 'enregistrer', ['lot' => $lot, 'valeurs.' . $lot . '.dev_back' => $jours], 'SaisieResteAFaire');
        $this->fiche = $this->navigateur->client()->getCrawler();
    }

    private function jeChoisisLeLotAvecLaFiche(string $libelle, string $nom): void
    {
        $this->fiche = $this->navigateur->client()->getCrawler();
        if (403 === $this->navigateur->reponse()->getStatusCode()) {
            return;
        }
        $this->jeChoisisLeLot($libelle);
    }

    private function cadre(): Crawler
    {
        return $this->cadre ?? throw new \LogicException('Aucun cadre d\'historique chargé.');
    }

    private function lotDe(string $nom, string $libelle): string
    {
        return $this->lotsParLibelle[$nom][$libelle] ?? throw new \LogicException(\sprintf('Lot « %s » du projet « %s » inconnu du scénario.', $libelle, $nom));
    }

    private function projet(string $nom): string
    {
        return $this->projets[$nom] ?? throw new \LogicException(\sprintf('Projet « %s » inconnu du scénario.', $nom));
    }

    private function lot(string $nom): string
    {
        return $this->lots[$nom] ?? throw new \LogicException(\sprintf('Lot du projet « %s » inconnu du scénario.', $nom));
    }

    private function fiche(): Crawler
    {
        return $this->fiche ?? throw new \LogicException('Aucune fiche ouverte.');
    }
}
