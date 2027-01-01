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

// Étapes de US-047 : déclaration d'un besoin de staffing (Live Component DeclarationBesoin), couverture, suppression et API.
final class BesoinContext implements Context
{
    private const array LIBELLES = ['dev_back' => 'Dév. back', 'qa' => 'QA'];

    private readonly BaseProjets $base;
    private string $projet = '';
    private ?Crawler $page = null;
    /** @var array<string, string> */
    private array $personnes = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur le besoin, un projet :nom de :chef')]
    public function unProjet(string $nom, string $chef): void
    {
        $this->projet = $this->base->creerProjet($chef);
        $this->connexion->update('projet', ['nom' => $nom], ['id' => $this->projet]);
    }

    #[Given('sur le besoin, des profils connus :a et :b')]
    public function desProfilsConnus(string $a, string $b): void
    {
        $this->base->creerCollaborateur($a);
        $this->base->creerCollaborateur($b);
    }

    #[Given('sur le besoin, un besoin :profil de :jours jours du :du au :au en :certitude')]
    public function unBesoin(string $profil, string $jours, string $du, string $au, string $certitude): void
    {
        $this->base->ajouterBesoin($this->projet, $profil, $jours, self::date($du), self::date($au), $certitude);
    }

    #[Given('sur le besoin, le projet porte déjà :nombre besoins')]
    public function leProjetPorteDejaDesBesoins(int $nombre): void
    {
        foreach (range(1, $nombre) as $ignore) {
            $this->base->ajouterBesoin($this->projet, 'dev_back', '2', '2027-02-01', '2027-02-26', 'probable');
        }
    }

    #[Given('sur le besoin, :nom de profil :profil est affectée :jours jours en :nature sur les semaines du :a et du :b')]
    public function estAffectee(string $nom, string $profil, string $jours, string $nature, string $a, string $b): void
    {
        foreach ([$a, $b] as $semaine) {
            $this->base->ajouterAffectation($this->projet, $this->personne($nom, $profil), self::date($semaine), $jours, $nature);
        }
    }

    #[Given('sur le besoin, :nom de profil :profil est affectée :jours jours en :nature sur la semaine du :semaine')]
    public function estAffecteeUneSemaine(string $nom, string $profil, string $jours, string $nature, string $semaine): void
    {
        $this->base->ajouterAffectation($this->projet, $this->personne($nom, $profil), self::date($semaine), $jours, $nature);
    }

    #[When('sur le besoin, j\'ouvre le staffing du projet')]
    public function jOuvreLeStaffing(): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet . '/staffing');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le besoin, je déclare à l\'écran :profil à :jours jours du :du au :au en :certitude')]
    public function jeDeclare(string $profil, string $jours, string $du, string $au, string $certitude): void
    {
        $this->jOuvreLeStaffing();
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'declarer', ['profil' => $profil, 'jours' => $jours, 'du' => $du, 'au' => $au, 'certitude' => $certitude], 'DeclarationBesoin');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le besoin, je demande la suppression du besoin :profil')]
    public function jeDemandeLaSuppression(string $profil): void
    {
        $this->jOuvreLeStaffing();
        $id = $this->connexion->fetchOne('SELECT id FROM besoin WHERE profil_code = :p', ['p' => $profil]);
        Verifier::vrai(\is_string($id), 'Le besoin existe.');
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'demanderSuppression', [], 'DeclarationBesoin', ['besoin' => \is_string($id) ? $id : '']);
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le besoin, je garde le besoin')]
    public function jeGarde(): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'garder', [], 'DeclarationBesoin');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le besoin, je confirme la suppression')]
    public function jeConfirme(): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->page(), 'supprimer', [], 'DeclarationBesoin');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le besoin, le directeur ouvre le staffing et ressources')]
    public function leDirecteurOuvre(): void
    {
        $this->navigateur->appeler('GET', '/staffing');
        $this->page = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le besoin, j\'appelle l\'API pour déclarer une saisie vide')]
    public function jAppelleLApiVide(): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projet . '/besoins', [], '{}');
    }

    #[Then('sur le besoin, un besoin :profil de :jours jours est enregistré par :auteur')]
    public function unBesoinEstEnregistre(string $profil, string $jours, string $auteur): void
    {
        $ligne = $this->connexion->fetchAssociative('SELECT profil_code, jours_par_semaine::text AS jours, declare_par, declare_le FROM besoin');
        Verifier::vrai(\is_array($ligne), 'Un besoin est enregistré.');
        Verifier::egal([$profil, $jours, $auteur], \is_array($ligne) ? [$ligne['profil_code'], $ligne['jours'], $ligne['declare_par']] : null, 'Besoin enregistré.');
    }

    #[Then('sur le besoin, un besoin :profil est enregistré')]
    public function unBesoinProfilEstEnregistre(string $profil): void
    {
        Verifier::egal(1, $this->connexion->fetchOne('SELECT COUNT(*) FROM besoin WHERE profil_code = :p', ['p' => $profil]), 'Besoin ' . $profil . '.');
    }

    #[Then('sur le besoin, aucun besoin n\'est enregistré')]
    public function aucunBesoin(): void
    {
        Verifier::egal(0, $this->connexion->fetchOne('SELECT COUNT(*) FROM besoin'), 'Besoins enregistrés.');
    }

    #[Then('sur le besoin, l\'écran liste :libelle avec :texte')]
    public function lEcranListe(string $libelle, string $texte): void
    {
        $this->jOuvreLeStaffing();
        $lignes = $this->page()->filter('[data-besoin]');
        Verifier::egal(1, \count($lignes), 'Besoins listés.');
        Verifier::vrai(str_contains($lignes->text(), $libelle) && str_contains((string) preg_replace('/\s+/u', ' ', $lignes->text()), $texte), 'La ligne dit « ' . $libelle . ' » et « ' . $texte . ' » : ' . $lignes->text());
    }

    #[Then('sur le besoin, la tuile :tuile du directeur ne dit pas :texte')]
    public function laTuileNeDitPas(string $tuile, string $texte): void
    {
        $noeud = $this->page()->filter('[data-tuile=' . $tuile . ']');
        Verifier::egal(1, \count($noeud), 'Tuile ' . $tuile . '.');
        Verifier::vrai(!str_contains($noeud->text(), $texte), 'La tuile ne dit pas « ' . $texte . ' ».');
    }

    #[Then('sur le besoin, les champs :a, :b, :c, :d et :e affichent un message')]
    public function cinqChamps(string $a, string $b, string $c, string $d, string $e): void
    {
        $this->champs([$a, $b, $c, $d, $e]);
    }

    #[Then('sur le besoin, les champs :a et :b affichent un message')]
    public function deuxChamps(string $a, string $b): void
    {
        $this->champs([$a, $b]);
    }

    #[Then('sur le besoin, l\'API répond 422 en nommant les :nombre champs')]
    public function lApiRepond422(int $nombre): void
    {
        Verifier::egal(422, $this->navigateur->reponse()->getStatusCode(), 'Statut de l\'API.');
        $detail = $this->navigateur->reponseJson()['detail'] ?? '';
        \assert(\is_string($detail));
        Verifier::egal($nombre, preg_match_all('/« [a-z]+ »/u', $detail), 'Champs nommés : ' . $detail);
    }

    #[Then('sur le besoin, :profil est :etat')]
    public function leBesoinEst(string $profil, string $etat): void
    {
        Verifier::egal($etat, $this->ligne($profil)->attr('data-etat'), 'État du besoin ' . $profil . '.');
    }

    #[Then('sur le besoin, :profil est :etat avec :texte')]
    public function leBesoinEstAvec(string $profil, string $etat, string $texte): void
    {
        $this->leBesoinEst($profil, $etat);
        Verifier::vrai(str_contains((string) preg_replace('/\s+/u', ' ', $this->ligne($profil)->text()), $texte), 'La ligne dit « ' . $texte . ' ».');
    }

    #[Then('sur le besoin, l\'API donne les mêmes états que l\'écran')]
    public function parite(): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->projet . '/besoins');
        $json = $this->navigateur->reponseJson();
        $liste = $json['member'] ?? $json['hydra:member'] ?? $json;
        Verifier::vrai(\is_array($liste) && [] !== $liste, 'L\'API liste des besoins.');
        foreach (\is_array($liste) ? $liste : [] as $besoin) {
            \assert(\is_array($besoin) && \is_string($besoin['profil'] ?? null));
            Verifier::egal($besoin['etat'], $this->ligne($besoin['profil'])->attr('data-etat'), 'État de ' . $besoin['profil'] . ' : API et écran.');
        }
    }

    #[Then('sur le besoin, la confirmation :texte est affichée')]
    public function laConfirmation(string $texte): void
    {
        $noeud = $this->page()->filter('[data-besoin-confirmer]');
        Verifier::egal(1, \count($noeud), 'Confirmation affichée.');
        Verifier::vrai(str_contains($noeud->text(), $texte), 'La confirmation dit « ' . $texte . ' ».');
    }

    #[Then('sur le besoin, l\'écran refuse la déclaration en rappelant le plafond de :nombre besoins')]
    public function lEcranRefuseLePlafond(int $nombre): void
    {
        $erreurs = $this->page()->filter('[data-besoin-erreurs]');
        Verifier::egal(1, \count($erreurs), 'Résumé d\'erreurs.');
        Verifier::vrai(str_contains($erreurs->text(), 'plus de ' . $nombre . ' besoins'), 'Le résumé rappelle le plafond : ' . $erreurs->text());
    }

    #[Then('sur le besoin, le projet compte toujours :nombre besoins')]
    public function leProjetCompteToujours(int $nombre): void
    {
        Verifier::egal($nombre, $this->connexion->fetchOne('SELECT COUNT(*) FROM besoin'), 'Besoins du projet.');
    }

    #[Then('sur le besoin, le formulaire de déclaration n\'est pas proposé')]
    public function pasDeFormulaire(): void
    {
        Verifier::egal(0, \count($this->page()->filter('[data-declaration-besoin]')), 'Formulaire de déclaration.');
    }

    #[Then('sur le besoin, l\'API refuse la déclaration avec :statut')]
    public function lApiRefuse(int $statut): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projet . '/besoins', [], json_encode(['profil' => 'qa', 'jours' => '2', 'du' => '2027-02-01', 'au' => '2027-02-05', 'certitude' => 'ferme'], JSON_THROW_ON_ERROR));
        Verifier::egal($statut, $this->navigateur->reponse()->getStatusCode(), 'Statut de l\'API.');
    }

    /** @param list<string> $champs */
    private function champs(array $champs): void
    {
        // Audit UX S7 n° 3 : le focus va sur le résumé d'erreurs (contrôleur Stimulus), et chaque message de champ n'est pas annoncé deux fois.
        $resume = $this->page()->filter('[data-besoin-erreurs][tabindex="-1"][data-focus-erreurs-target=resume]');
        Verifier::egal(1, \count($resume), 'Résumé d\'erreurs focalisable.');
        $selecteurs = ['profil' => 'select[data-champ-profil]', 'jours' => 'input[data-champ-jours]', 'du' => 'input[data-champ-du]', 'au' => 'input[data-champ-au]'];
        foreach ($champs as $champ) {
            if ('certitude' === $champ) {
                Verifier::vrai(\count($this->page()->filter('#champ-besoin-certitude [data-besoin-erreur-champ]')) > 0, 'Message sur la certitude.');
                continue;
            }
            $noeud = $this->page()->filter($selecteurs[$champ]);
            Verifier::egal('true', $noeud->attr('aria-invalid'), 'Champ ' . $champ . ' invalide.');
            Verifier::vrai(\count($this->page()->filter('#' . $noeud->attr('aria-describedby') . '[data-besoin-erreur-champ]')) > 0, 'Message lié au champ ' . $champ . '.');
        }
    }

    private function ligne(string $profil): Crawler
    {
        $ligne = $this->page()->filter('[data-besoin][data-profil=' . $profil . ']');
        Verifier::egal(1, \count($ligne), 'Ligne du besoin ' . $profil . ' (' . (self::LIBELLES[$profil] ?? $profil) . ').');

        return $ligne;
    }

    private function personne(string $nom, string $profil): string
    {
        if (!isset($this->personnes[$nom])) {
            $id = $this->base->creerCollaborateur($profil);
            $this->connexion->update('collaborateur', ['nom_affiche' => $nom], ['id' => $id]);
            $this->personnes[$nom] = $id;
        }

        return $this->personnes[$nom];
    }

    private function page(): Crawler
    {
        return $this->page ?? throw new \LogicException('Aucun écran ouvert.');
    }

    private static function date(string $jjmmaaaa): string
    {
        return (\DateTimeImmutable::createFromFormat('!d/m/Y', $jjmmaaaa) ?: throw new \LogicException('Date invalide.'))->format('Y-m-d');
    }
}
