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

// Étapes de US-060 : carte « Risques majeurs » de la fiche (Live Component DeclarationRisque), bandeau du point hebdomadaire et parité avec l'API.
final class RisquesContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> identifiant du projet par nom */
    private array $projets = [];
    private string $courant = '';
    private ?Crawler $page = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur les risques, un projet :nom de :chef')]
    public function unProjet(string $nom, string $chef): void
    {
        $id = $this->base->creerProjet($chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $id]);
        $this->projets[$nom] = $id;
        $this->courant = '' === $this->courant ? $id : $this->courant;
    }

    #[Given('sur les risques, le projet porte déjà :nombre risques ouverts')]
    public function leProjetPorteDeja(int $nombre): void
    {
        foreach (range(1, $nombre) as $rang) {
            $this->base->ajouterRisque($this->courant, 'Risque ' . $rang, '2027-02-1' . $rang);
        }
    }

    #[Given('sur les risques, un risque ouvert :libelle dont l\'action est à faire pour le :jour')]
    public function unRisqueOuvert(string $libelle, string $jour): void
    {
        $this->base->ajouterRisque($this->courant, $libelle, self::iso($jour));
    }

    #[When('sur les risques, je déclare à l\'écran le risque :libelle de gravité :gravite, action :action, responsable :responsable, échéance :echeance')]
    public function jeDeclare(string $libelle, string $gravite, string $action, string $responsable, string $echeance): void
    {
        $this->ouvrirFiche($this->courant);
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'declarer', ['libelle' => $libelle, 'gravite' => $gravite, 'action' => $action, 'responsable' => $responsable, 'echeance' => $echeance], 'DeclarationRisque');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur les risques, je modifie à l\'écran le risque :ancien en :libelle de gravité :gravite, action :action, responsable :responsable, échéance :echeance')]
    public function jeModifie(string $ancien, string $libelle, string $gravite, string $action, string $responsable, string $echeance): void
    {
        $this->ouvrirFiche($this->courant);
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'modifier', [], 'DeclarationRisque', ['risque' => $this->identifiant($ancien)]);
        $this->page = $this->navigateur->client()->getCrawler();
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'declarer', ['libelle' => $libelle, 'gravite' => $gravite, 'action' => $action, 'responsable' => $responsable, 'echeance' => $echeance], 'DeclarationRisque');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur les risques, je demande la clôture du risque :libelle')]
    public function jeDemandeLaCloture(string $libelle): void
    {
        $this->ouvrirFiche($this->courant);
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'demanderCloture', [], 'DeclarationRisque', ['risque' => $this->identifiant($libelle)]);
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur les risques, je garde le risque')]
    public function jeGarde(): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'garder', [], 'DeclarationRisque');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur les risques, je confirme la clôture')]
    public function jeConfirme(): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'clore', [], 'DeclarationRisque');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur les risques, j\'ouvre la fiche du projet :nom')]
    public function jOuvreLaFiche(string $nom): void
    {
        $this->ouvrirFiche($this->projets[$nom] ?? throw new \LogicException('Projet inconnu : ' . $nom));
    }

    #[When('sur les risques, j\'ouvre le point hebdomadaire du projet')]
    public function jOuvreLePoint(): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->courant . '/point-hebdomadaire');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur les risques, j\'appelle l\'API pour déclarer un quatrième risque')]
    public function jAppelleLApiQuatrieme(): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->courant . '/risques', [], self::corps());
    }

    #[When('sur les risques, j\'appelle l\'API pour déclarer une saisie vide')]
    public function jAppelleLApiVide(): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->courant . '/risques', [], '{}');
    }

    #[When('sur les risques, j\'appelle l\'API pour déclarer un risque sur le projet :nom')]
    public function jAppelleLApiSurLeProjet(string $nom): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . ($this->projets[$nom] ?? '') . '/risques', [], self::corps());
    }

    #[When('sur les risques, j\'appelle l\'API pour clore le risque du projet :nom')]
    public function jAppelleLApiPourClore(string $nom): void
    {
        $projet = $this->projets[$nom] ?? '';
        $id = $this->connexion->fetchOne('SELECT id FROM risque WHERE projet_id = :p LIMIT 1', ['p' => $projet]);
        $id = \is_string($id) ? $id : $this->base->ajouterRisque($projet, 'Risque de ' . $nom, '2027-02-26');
        $this->navigateur->appeler('POST', '/api/v1/projets/' . ($this->projets[$nom] ?? '') . '/risques/' . (\is_string($id) ? $id : '') . '/cloture', [], '{}');
    }

    #[When('sur les risques, j\'appelle la déclaration du composant')]
    public function jAppelleLeComposant(): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'declarer', ['libelle' => 'Intrus', 'gravite' => 'faible', 'action' => 'Agir', 'responsable' => 'Moi', 'echeance' => '29/01/2027'], 'DeclarationRisque');
    }

    #[Then('sur les risques, la carte liste :libelle avec :a, :b et :c')]
    public function laCarteListeTrois(string $libelle, string $a, string $b, string $c): void
    {
        $this->laCarteContient($libelle, [$a, $b, $c]);
    }

    #[Then('sur les risques, la carte liste :libelle avec :texte')]
    public function laCarteListe(string $libelle, string $texte): void
    {
        $this->laCarteContient($libelle, [$texte]);
    }

    #[Then('sur les risques, la carte ne liste plus :libelle')]
    public function laCarteNeListePlus(string $libelle): void
    {
        $this->ouvrirFiche($this->courant);
        Verifier::egal(0, \count($this->page()->filter('[data-risque]')->reduce(static fn(Crawler $r): bool => str_contains($r->text(), $libelle))), 'Risque encore listé.');
    }

    #[Then('sur les risques, la carte dit :texte')]
    public function laCarteDit(string $texte): void
    {
        Verifier::vrai(str_contains((string) preg_replace('/\s+/u', ' ', $this->page()->filter('[data-risques]')->text()), $texte), 'La carte dit « ' . $texte . ' ».');
    }

    #[Then('sur les risques, l\'API donne la même liste que l\'écran')]
    public function parite(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->courant . '/risques');
        $json = $this->navigateur->reponseJson();
        $liste = $json['member'] ?? $json['hydra:member'] ?? $json;
        Verifier::vrai(\is_array($liste) && [] !== $liste, 'L\'API liste des risques.');
        $this->ouvrirFiche($this->courant);
        $ecran = $this->page()->filter('[data-risque]')->each(static fn(Crawler $r): string => (string) $r->attr('data-risque'));
        $api = array_map(static fn(mixed $r): string => \is_array($r) && \is_string($r['id'] ?? null) ? $r['id'] : '', \is_array($liste) ? array_values($liste) : []);
        Verifier::egal($api, $ecran, 'Mêmes risques, même ordre : API et écran.');
    }

    #[Then('sur les risques, le bouton d\'ajout est désactivé avec l\'explication de la limite')]
    public function boutonDesactive(): void
    {
        $this->ouvrirFiche($this->courant);
        $bouton = $this->page()->filter('[data-risque-ajouter]');
        Verifier::egal(1, \count($bouton), 'Bouton d\'ajout.');
        Verifier::egal('true', $bouton->attr('aria-disabled'), 'Bouton désactivé.');
        Verifier::vrai(str_contains($this->page()->filter('[data-risque-plafond]')->text(), 'Limite atteinte : clore un risque pour en ajouter un.'), 'Explication de la limite.');
    }

    #[Then('sur les risques, l\'écran refuse avec :message')]
    public function lEcranRefuse(string $message): void
    {
        $erreurs = $this->page()->filter('[data-risque-erreurs][tabindex="-1"][data-focus-erreurs-target=resume]');
        Verifier::egal(1, \count($erreurs), 'Résumé d\'erreurs focalisable.');
        Verifier::vrai(str_contains($erreurs->text(), $message), 'Le résumé dit « ' . $message . ' » : ' . $erreurs->html());
    }

    #[Then('sur les risques, le projet porte toujours :nombre risques ouverts')]
    public function leProjetPorteToujours(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne("SELECT COUNT(*) FROM risque WHERE statut = 'ouvert' AND projet_id = :p", ['p' => $this->courant]), 'Risques ouverts.');
    }

    #[Then('sur les risques, les champs :a, :b, :c, :d et :e affichent un message')]
    public function cinqChamps(string $a, string $b, string $c, string $d, string $e): void
    {
        $resume = $this->page()->filter('[data-risque-erreurs][tabindex="-1"][data-focus-erreurs-target=resume]');
        Verifier::egal(1, \count($resume), 'Résumé d\'erreurs focalisable.');
        foreach ([$a, $b, $c, $d, $e] as $champ) {
            // La gravité est un groupe de boutons radio : le message la désigne, aria-invalid ne s'applique pas à un groupe.
            if ('gravite' !== $champ) {
                Verifier::egal('true', $this->page()->filter('#champ-risque-' . $champ)->attr('aria-invalid'), 'Champ ' . $champ . ' invalide.');
            }
            Verifier::vrai(\count($this->page()->filter('[data-risque-erreur-champ="' . $champ . '"]')) > 0, 'Message sur le champ ' . $champ . '.');
        }
    }

    #[Then('sur les risques, l\'API répond 422 avec :message')]
    public function lApiRepond422Avec(string $message): void
    {
        Verifier::egal(422, $this->navigateur->reponse()->getStatusCode(), 'Statut de l\'API.');
        $detail = $this->navigateur->reponseJson()['detail'] ?? '';
        Verifier::vrai(\is_string($detail) && str_contains($detail, $message), 'Le détail dit « ' . $message . ' ».');
    }

    #[Then('sur les risques, l\'API répond 422 en nommant les :nombre champs')]
    public function lApiRepond422(int $nombre): void
    {
        Verifier::egal(422, $this->navigateur->reponse()->getStatusCode(), 'Statut de l\'API.');
        $detail = $this->navigateur->reponseJson()['detail'] ?? '';
        \assert(\is_string($detail));
        Verifier::egal($nombre, preg_match_all('/« [a-z]+ »/u', $detail), 'Champs nommés : ' . $detail);
    }

    #[Then('sur les risques, le bandeau :titre cite :libelle, son action et l\'échéance :jour échue depuis :jours jours')]
    public function leBandeauCite(string $titre, string $libelle, string $jour, int $jours): void
    {
        $bandeau = $this->page()->filter('[data-risques-echus]');
        Verifier::egal(1, \count($bandeau), 'Bandeau des actions échues.');
        $texte = (string) preg_replace('/\s+/u', ' ', $bandeau->text());
        foreach ([$titre, $libelle, 'Agir sur ' . $libelle, $jour, 'Échue depuis ' . $jours . ' jours'] as $attendu) {
            Verifier::vrai(str_contains($texte, $attendu), 'Le bandeau dit « ' . $attendu . ' » : ' . $texte);
        }
        Verifier::vrai(\count($bandeau->filter('a[href*="/projets/' . $this->courant . '"]')) > 0, 'Lien vers la fiche.');
    }

    #[Then('sur les risques, le bandeau précède la première section du point')]
    public function leBandeauPrecede(): void
    {
        $html = $this->navigateur->client()->getResponse()->getContent();
        \assert(\is_string($html));
        $bandeau = strpos($html, 'data-risques-echus');
        $section = strpos($html, 'titre-point-raf');
        Verifier::vrai(false !== $bandeau && false !== $section && $bandeau < $section, 'Le bandeau est avant « 1. Reste à faire ».');
    }

    #[Then('sur les risques, l\'API du point à ouvrir expose :nombre risque échu')]
    public function lApiExpose(int $nombre): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->courant . '/points-hebdo/nouveau');
        $echus = $this->navigateur->reponseJson()['risquesEchus'] ?? null;
        Verifier::egal($nombre, \is_array($echus) ? \count($echus) : -1, 'Risques échus de l\'API.');
        Verifier::egal($nombre, \count($this->page()->filter('[data-risque-echu]')), 'Risques échus de l\'écran.');
    }

    #[Then('sur les risques, le point n\'a pas de bandeau d\'actions échues')]
    public function pasDeBandeau(): void
    {
        Verifier::egal(0, \count($this->page()->filter('[data-risques-echus]')), 'Bandeau des actions échues.');
    }

    #[Then('sur les risques, la confirmation de clôture est affichée')]
    public function laConfirmationEstAffichee(): void
    {
        $confirmation = $this->page()->filter('[data-risque-confirmer]');
        Verifier::egal(1, \count($confirmation), 'Confirmation de clôture.');
        Verifier::vrai(str_contains($confirmation->text(), 'Clore ce risque'), 'La confirmation demande de clore le risque.');
    }

    #[Then('sur les risques, l\'accès est refusé avec :statut')]
    public function lAccesEstRefuse(int $statut): void
    {
        Verifier::egal($statut, $this->navigateur->reponse()->getStatusCode(), 'Statut de la réponse.');
    }

    #[Then('sur les risques, aucune action de gestion n\'est proposée')]
    public function aucuneAction(): void
    {
        foreach (['[data-risque-ajouter]', '[data-risque-modifier]', '[data-risque-clore]', '[data-declaration-risque]'] as $selecteur) {
            Verifier::egal(0, \count($this->page()->filter($selecteur)), 'Aucun ' . $selecteur . ' pour qui ne gère pas.');
        }
    }

    /** @param list<string> $textes */
    private function laCarteContient(string $libelle, array $textes): void
    {
        $this->ouvrirFiche($this->courant);
        $lignes = $this->page()->filter('[data-risque]')->reduce(static fn(Crawler $r): bool => str_contains($r->text(), $libelle));
        Verifier::egal(1, \count($lignes), 'Risque « ' . $libelle . ' » listé.');
        $texte = (string) preg_replace('/\s+/u', ' ', $lignes->text());
        foreach ($textes as $attendu) {
            Verifier::vrai(str_contains($texte, $attendu), 'La ligne dit « ' . $attendu . ' » : ' . $texte);
        }
    }

    private function ouvrirFiche(string $projet): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $projet);
        $this->page = $this->navigateur->client()->getCrawler();
    }

    private function identifiant(string $libelle): string
    {
        $id = $this->connexion->fetchOne('SELECT id FROM risque WHERE libelle = :l AND projet_id = :p', ['l' => $libelle, 'p' => $this->courant]);
        Verifier::vrai(\is_string($id), 'Le risque « ' . $libelle . ' » existe.');

        return \is_string($id) ? $id : '';
    }

    private function page(): Crawler
    {
        return $this->page ?? throw new \LogicException('Aucun écran ouvert.');
    }

    private static function corps(): string
    {
        return json_encode(['libelle' => 'Nouveau', 'gravite' => 'faible', 'action' => 'Agir', 'responsable' => 'Camille', 'echeance' => '2027-02-26'], JSON_THROW_ON_ERROR);
    }

    private static function iso(string $jjmmaaaa): string
    {
        return (\DateTimeImmutable::createFromFormat('!d/m/Y', $jjmmaaaa) ?: throw new \LogicException('Date invalide.'))->format('Y-m-d');
    }
}
