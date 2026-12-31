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

// Étapes de US-020 : chiffres de pilotage de la BU par l'API (même handler et même droit que l'écran).
// Toutes les phrases commencent par « sur les chiffres de la BU » : elles ne se confondent pas avec celles des autres écrans.
final class ChiffresBuContext implements Context
{
    private readonly BaseProjets $base;
    private ?int $statut = null;
    /** @var array<string, mixed> */
    private array $api = [];

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur les chiffres de la BU, :nombre personnes facturables ont un TACE de :taux % le mois dernier')]
    public function desPersonnesAvecUnTace(int $nombre, string $taux): void
    {
        $this->base->definirCoutProfil('dev', '300');
        $projet = $this->base->creerProjet(montantContrat: '100000');
        $lot = $this->base->creerLot($projet, '200');
        $jours = number_format(self::joursOuvres(self::moisDernier()) * (int) $taux / 100, 2, '.', '');
        $lundi = (new \DateTimeImmutable(self::moisDernier() . '-01'))->modify('first monday of this month')->format('Y-m-d');
        foreach (range(1, $nombre) as $_) {
            $this->base->ajouterTempsDe($this->base->creerCollaborateur('dev'), $projet, $lot, $lundi, $jours);
        }
    }

    #[Given('sur les chiffres de la BU, le dernier import de temps date du :jour')]
    public function unImportDeTemps(string $jour): void
    {
        $this->base->creerProjet(); // crée la source de test
        $this->connexion->insert('import', [
            'id' => Uuid::v7()->toRfc4122(), 'type_objet' => 'temps', 'statut' => 'applique', 'lignes' => 1,
            'recu_le' => $jour . 'T06:00:00+01:00', 'applique_le' => $jour . 'T06:00:00+01:00', 'source_id' => $this->connexion->fetchOne('SELECT id FROM source LIMIT 1'),
        ]);
    }

    #[Given('sur les chiffres de la BU, des échéances prévues pour :prevu € dont :facture € facturés ce mois-ci')]
    public function desEcheancesPrevues(string $prevu, string $facture): void
    {
        $projet = $this->base->creerProjet(montantContrat: '500000');
        $aujourdhui = (HorlogeFigee::relatif('today'))->format('Y-m-d');
        $finDuMois = (HorlogeFigee::relatif('last day of this month'))->format('Y-m-d');
        $this->base->ajouterEcheance($projet, 'Jalon facturé', $aujourdhui, $facture, 'facturee', $aujourdhui);
        $this->base->ajouterEcheance($projet, 'Solde', $finDuMois, (string) ((int) $prevu - (int) $facture), 'a_facturer');
    }

    #[Given('sur les chiffres de la BU, :total personnes facturables dont :affectees affectée(s) la dernière semaine du mois dernier')]
    public function desPersonnesAffectees(int $total, int $affectees): void
    {
        $projet = $this->base->creerProjet(montantContrat: '100000');
        $lundi = (HorlogeFigee::relatif('last day of last month'))->modify('monday this week')->format('Y-m-d');
        foreach (range(1, $total) as $rang) {
            $personne = $this->base->creerCollaborateur('dev');
            if ($rang <= $affectees) {
                $this->base->ajouterAffectation($projet, $personne, $lundi, '5');
            }
        }
    }

    #[When('sur les chiffres de la BU, je consulte le mois dernier')]
    public function jeConsulteLeMoisDernier(): void
    {
        $this->consulter('?mois=' . self::moisDernier());
    }

    #[When('sur les chiffres de la BU, je consulte le mois en cours')]
    public function jeConsulteLeMoisEnCours(): void
    {
        $this->consulter('');
    }

    #[When('sur les chiffres de la BU, je consulte les chiffres de :mois')]
    public function jeConsulteUnMois(string $mois): void
    {
        $this->consulter('?mois=' . $mois);
    }

    #[Then('sur les chiffres de la BU, l\'API répond :statut')]
    public function lApiRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statut, 'Statut de l\'API.');
        if (422 === $statut) {
            Verifier::vrai(str_contains((string) $this->navigateur->reponse()->headers->get('content-type'), 'application/problem+json'), 'Problème RFC 9457.');
        }
    }

    #[Then('sur les chiffres de la BU, les chiffres sont :codes')]
    public function lesChiffresSont(string $codes): void
    {
        Verifier::egal(explode(', ', $codes), array_column($this->chiffres(), 'code'), 'Chiffres, dans l\'ordre de l\'écran.');
    }

    #[Then('sur les chiffres de la BU, le chiffre :code vaut :valeur avec une cible de :cible')]
    public function leChiffreVaut(string $code, string $valeur, string $cible): void
    {
        $chiffre = $this->chiffre($code);
        Verifier::egal([$valeur, $cible], [$chiffre['valeur'] ?? null, $this->cible($chiffre)['min'] ?? null], 'Valeur et cible de ' . $code . '.');
    }

    #[Then('sur les chiffres de la BU, le chiffre :code a une cible de :min à :max')]
    public function leChiffreALaCible(string $code, string $min, string $max): void
    {
        $cible = $this->cible($this->chiffre($code));
        Verifier::egal([$min, $max], [$cible['min'] ?? null, $cible['max'] ?? null], 'Cible de ' . $code . '.');
    }

    #[Then('sur les chiffres de la BU, le chiffre :code est :niveau la cible')]
    public function leChiffreEstFaceALaCible(string $code, string $niveau): void
    {
        Verifier::egal($niveau, $this->chiffre($code)['niveau'] ?? null, 'Niveau de ' . $code . '.');
    }

    #[Then('sur les chiffres de la BU, le chiffre :code porte le libellé :libelle')]
    public function leChiffrePorteLeLibelle(string $code, string $libelle): void
    {
        Verifier::egal($libelle, $this->chiffre($code)['niveauLibelle'] ?? null, 'Libellé du niveau de ' . $code . '.');
    }

    #[Then('sur les chiffres de la BU, la tendance de :code compte :nombre mois dont le dernier est le mois dernier')]
    public function laTendance(string $code, int $nombre): void
    {
        $tendance = $this->chiffre($code)['tendance'] ?? [];
        \assert(\is_array($tendance));
        Verifier::egal($nombre, \count($tendance), 'Mois de la tendance.');
        $dernier = $tendance[$nombre - 1] ?? [];
        \assert(\is_array($dernier));
        Verifier::egal(self::moisDernier(), $dernier['mois'] ?? null, 'Dernier mois de la tendance.');
    }

    #[Then('sur les chiffres de la BU, la formule de :code est donnée en toutes lettres')]
    public function laFormule(string $code): void
    {
        $formule = $this->chiffre($code)['formule'] ?? null;
        Verifier::vrai(\is_string($formule) && mb_strlen($formule) > 20, 'La formule de ' . $code . ' est donnée.');
    }

    #[Then('sur les chiffres de la BU, le chiffre :code est non disponible')]
    public function leChiffreEstNonDisponible(string $code): void
    {
        $chiffre = $this->chiffre($code);
        Verifier::egal([null, false], [$chiffre['valeur'] ?? null, $chiffre['disponible'] ?? null], $code . ' est non disponible.');
    }

    #[Then('sur les chiffres de la BU, le chiffre :code est disponible')]
    public function leChiffreEstDisponible(string $code): void
    {
        Verifier::egal(true, $this->chiffre($code)['disponible'] ?? null, $code . ' est disponible.');
    }

    #[Then('sur les chiffres de la BU, le chiffre :code est masqué avec un motif')]
    public function leChiffreEstMasque(string $code): void
    {
        $chiffre = $this->chiffre($code);
        Verifier::egal(null, $chiffre['valeur'] ?? null, $code . ' est vide.');
        Verifier::vrai(\is_string($chiffre['masque'] ?? null) && str_starts_with((string) $chiffre['masque'], 'Masqué'), $code . ' porte son motif.');
    }

    #[Then('sur les chiffres de la BU, la fraîcheur de :code est le :jour')]
    public function laFraicheur(string $code, string $jour): void
    {
        $fraicheur = $this->chiffre($code)['fraicheur'] ?? null;
        Verifier::vrai(\is_string($fraicheur) && str_starts_with($fraicheur, $jour), 'La fraîcheur de ' . $code . ' est le ' . $jour . '.');
    }

    #[When('sur les chiffres de la BU, j\'ouvre l\'accueil')]
    public function jOuvreLAccueil(): void
    {
        $this->navigateur->appeler('GET', '/accueil');
        $this->statut = $this->navigateur->reponse()->getStatusCode();
    }

    #[When('sur les chiffres de la BU, j\'ouvre le détail de :code pour le mois dernier')]
    public function jOuvreLeDetail(string $code): void
    {
        $this->navigateur->appeler('GET', '/bu/chiffres/' . $code . '?mois=' . self::moisDernier());
        $this->statut = $this->navigateur->reponse()->getStatusCode();
    }

    #[Then('sur les chiffres de la BU, l\'accueil montre les tuiles :codes')]
    public function lAccueilMontreLesTuiles(string $codes): void
    {
        $tuiles = $this->page()->filter('[data-chiffres-bu] [data-chiffre-bu-tuile]')->each(static fn(Crawler $n): string => (string) $n->attr('data-chiffre-bu-tuile'));
        Verifier::egal(explode(', ', $codes), $tuiles, 'Tuiles de l\'accueil, dans l\'ordre de la maquette.');
    }

    #[Then('sur les chiffres de la BU, l\'accueil ne montre aucune tuile')]
    public function lAccueilNeMontreAucuneTuile(): void
    {
        Verifier::egal(0, $this->page()->filter('[data-chiffres-bu]')->count(), 'Pas de bloc des chiffres de la BU.');
    }

    #[Then('sur les chiffres de la BU, la tuile :code dit :texte')]
    public function laTuileDit(string $code, string $texte): void
    {
        $contenu = $this->texte('[data-chiffre-bu-tuile=' . $code . ']');
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('La tuile %s dit « %s » (obtenu « %s »).', $code, $texte, $contenu));
    }

    #[Then('sur les chiffres de la BU, la tuile :code ne dit pas :texte')]
    public function laTuileNeDitPas(string $code, string $texte): void
    {
        $contenu = $this->texte('[data-chiffre-bu-tuile=' . $code . ']');
        Verifier::vrai(!str_contains($contenu, $texte), \sprintf('La tuile %s ne dit pas « %s » (obtenu « %s »).', $code, $texte, $contenu));
    }

    #[Then('sur les chiffres de la BU, la sous-ligne de :code est :texte')]
    public function laSousLigneEst(string $code, string $texte): void
    {
        $sousLigne = $this->chiffre($code)['sousLigne'] ?? null;
        \assert(\is_array($sousLigne));
        Verifier::egal($texte, $sousLigne['texte'] ?? null, 'Sous-ligne de ' . $code . '.');
    }

    #[Then('sur les chiffres de la BU, la mesure :mesure de :code vaut :valeur')]
    public function laMesureVaut(string $mesure, string $code, string $valeur): void
    {
        $sousLigne = $this->chiffre($code)['sousLigne'] ?? null;
        \assert(\is_array($sousLigne) && \is_array($sousLigne['mesures'] ?? null));
        Verifier::egal($valeur, $sousLigne['mesures'][$mesure] ?? null, 'Mesure ' . $mesure . ' de ' . $code . '.');
    }

    #[Then('sur les chiffres de la BU, la tuile :code renvoie vers son détail')]
    public function laTuileRenvoieVersSonDetail(string $code): void
    {
        Verifier::egal(1, $this->page()->filter('[data-chiffre-bu-tuile=' . $code . '] a[href="/bu/chiffres/' . $code . '"]')->count(), 'Lien vers le détail de ' . $code . '.');
    }

    #[Then('sur les chiffres de la BU, le détail dit :texte')]
    public function leDetailDit(string $texte): void
    {
        $contenu = $this->texte('[data-chiffre-bu]');
        Verifier::vrai(str_contains($contenu, $texte), \sprintf('Le détail dit « %s » (obtenu « %s »).', $texte, $contenu));
    }

    #[Then('sur les chiffres de la BU, le détail montre une tendance de :nombre mois')]
    public function leDetailMontreUneTendance(int $nombre): void
    {
        Verifier::egal($nombre, $this->page()->filter('[data-tendance] tbody tr')->count(), 'Mois du tableau de tendance.');
    }

    #[Then('sur les chiffres de la BU, la page répond :statut')]
    public function laPageRepond(int $statut): void
    {
        Verifier::egal($statut, $this->statut, 'Statut de la page.');
    }

    private function page(): Crawler
    {
        return new Crawler($this->navigateur->reponse()->getContent() ?: '');
    }

    private function texte(string $selecteur): string
    {
        $noeud = $this->page()->filter($selecteur);
        Verifier::vrai($noeud->count() > 0, 'Élément ' . $selecteur . ' présent.');

        return trim((string) preg_replace('/\s+/u', ' ', $noeud->first()->text()));
    }

    private function consulter(string $requete): void
    {
        $this->navigateur->appeler('GET', '/api/v1/bu/chiffres' . $requete);
        $this->statut = $this->navigateur->reponse()->getStatusCode();
        $this->api = 200 === $this->statut ? $this->navigateur->reponseJson() : [];
    }

    /** @return list<array<string, mixed>> */
    private function chiffres(): array
    {
        $chiffres = $this->api['chiffres'] ?? [];
        \assert(\is_array($chiffres));

        /** @var list<array<string, mixed>> $chiffres */
        return $chiffres;
    }

    /** @return array<string, mixed> */
    private function chiffre(string $code): array
    {
        foreach ($this->chiffres() as $chiffre) {
            if ($code === ($chiffre['code'] ?? null)) {
                return $chiffre;
            }
        }

        throw new \LogicException('Chiffre « ' . $code . ' » absent de la réponse.');
    }

    /**
     * @param array<string, mixed> $chiffre
     *
     * @return array<string, mixed>
     */
    private function cible(array $chiffre): array
    {
        $cible = $chiffre['cible'] ?? [];
        \assert(\is_array($cible));

        /** @var array<string, mixed> $cible */
        return $cible;
    }

    private static function moisDernier(): string
    {
        return (HorlogeFigee::relatif('first day of last month'))->format('Y-m');
    }

    private static function joursOuvres(string $mois): int
    {
        $jours = 0;
        $debut = new \DateTimeImmutable($mois . '-01');
        for ($jour = $debut; $jour <= $debut->modify('last day of this month'); $jour = $jour->modify('+1 day')) {
            $jours += (int) $jour->format('N') < 6 ? 1 : 0;
        }

        return $jours;
    }
}
