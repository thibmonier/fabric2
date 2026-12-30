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

// Étapes de US-011 à US-013 : point hebdomadaire par l'API (phrases préfixées par l'écran pour éviter les ambiguïtés).
final class PointHebdoContext implements Context
{
    private readonly BaseProjets $base;
    /** @var array<string, string> */
    private array $projets = [];
    /** @var array<string, mixed> */
    private array $corps = [];
    private ?Crawler $ecran = null;

    public function __construct(private readonly Navigateur $navigateur, private readonly Connection $connexion)
    {
        $this->base = new BaseProjets($connexion);
    }

    #[Given('sur le point hebdomadaire, un projet :nom de :chef avec :consomme j consommés et :reste j de reste à faire')]
    public function unProjet(string $nom, string $chef, string $consomme, string $reste): void
    {
        $this->projets[$nom] = $this->base->creerProjet($chef, '94500', '135');
        $lot = $this->base->creerLot($this->projets[$nom], '135');
        $this->base->ajouterTemps($this->projets[$nom], $lot, '2026-01-05', $consomme);
        // Saisi il y a deux jours : un reste à faire de plus de 28 jours rendrait le projet rouge (règle d'ancienneté) et exigerait une justification.
        $this->base->ajouterResteAFaire($lot, str_replace(',', '.', $reste), (new \DateTimeImmutable('-2 days', new \DateTimeZone('Europe/Paris')))->format(\DATE_ATOM));
    }

    #[Given('sur le point hebdomadaire, le projet :nom a un point de la semaine précédente avec la note :note')]
    public function unPointPrecedent(string $nom, string $note): void
    {
        $id = Uuid::v7()->toRfc4122();
        $this->connexion->insert('point_hebdo', [
            'id' => $id,
            'projet_id' => $this->projet($nom),
            'semaine' => (new \DateTimeImmutable('monday last week', new \DateTimeZone('Europe/Paris')))->format('Y-m-d'),
            'synthese' => $note,
            'statut_global' => 'vert',
            'statut_affiche' => 'vert',
            'saisi_par' => 'camille-cp',
            'saisi_le' => '2026-12-21T09:00:00+01:00',
        ]);
        foreach (['delais', 'perimetre_qualite', 'budget', 'relation_client'] as $axe) {
            $this->connexion->insert('cotation', ['id' => Uuid::v7()->toRfc4122(), 'point_hebdo_id' => $id, 'axe' => $axe, 'niveau' => 'vert', 'tendance' => 'stable']);
        }
    }

    #[Given('sur le point hebdomadaire, le projet :nom a un jalon dans :jours jours')]
    public function unJalon(string $nom, int $jours): void
    {
        $this->base->creerJalon($this->projet($nom), $this->dans($jours));
    }

    #[Given('sur le point hebdomadaire, le projet :nom a un point de la semaine précédente avec le jalon dans :jours jours et la confiance :confiance')]
    public function unPointPrecedentAvecJalon(string $nom, int $jours, int $confiance): void
    {
        $this->unPointPrecedent($nom, 'Semaine précédente');
        $jalon = $this->connexion->fetchOne('SELECT id FROM jalon WHERE projet_id = :p', ['p' => $this->projet($nom)]);
        $this->connexion->update('point_hebdo', ['jalon_id' => $jalon, 'jalon_date' => $this->dans($jours), 'confiance_jalon' => $confiance, 'derive_jalon_jours' => 0], ['projet_id' => $this->projet($nom)]);
    }

    #[When('sur le point hebdomadaire, j\'enregistre le point du projet :nom avec la confiance :confiance et le jalon décalé à :jours jours')]
    public function jEnregistreAvecJalonDecale(string $nom, int $confiance, int $jours): void
    {
        $this->enregistrer($nom, 'vert', $this->cotations('vert'), null, ['confianceJalon' => $confiance, 'dateJalon' => $this->dans($jours)]);
    }

    #[When('sur le point hebdomadaire, j\'enregistre le point du projet :nom avec la confiance :confiance et le jalon inchangé')]
    public function jEnregistreAvecJalonInchange(string $nom, int $confiance): void
    {
        $this->enregistrer($nom, 'vert', $this->cotations('vert'), null, ['confianceJalon' => $confiance]);
    }

    #[Then('sur le point hebdomadaire, la dérive du jalon est de :jours jour(s)')]
    public function laDeriveDuJalon(int $jours): void
    {
        $jalon = $this->corps['jalon'] ?? null;
        Verifier::egal($jours, \is_array($jalon) ? ($jalon['deriveJours'] ?? null) : null, 'Dérive du jalon.');
    }

    #[Then('sur le point hebdomadaire, la confiance préremplie est :confiance')]
    public function laConfiancePreremplie(int $confiance): void
    {
        $valeurs = $this->corps['valeurs'] ?? null;
        Verifier::egal($confiance, \is_array($valeurs) ? ($valeurs['confianceJalon'] ?? null) : null, 'Confiance préremplie.');
    }

    #[Then('sur le point hebdomadaire, la confiance est désactivée avec l\'explication :motif')]
    public function laConfianceEstDesactivee(string $motif): void
    {
        Verifier::egal([false, $motif], [$this->corps['confianceActive'] ?? null, $this->corps['confianceMotif'] ?? null], 'Confiance désactivée.');
    }

    #[When('sur le point hebdomadaire, j\'ouvre le nouveau point du projet :nom')]
    public function jOuvreLeNouveauPoint(string $nom): void
    {
        $this->navigateur->appeler('GET', '/api/v1/projets/' . $this->projet($nom) . '/points-hebdo/nouveau');
        $this->corps = 200 === $this->navigateur->reponse()->getStatusCode() ? $this->navigateur->reponseJson() : [];
    }

    #[When('sur le point hebdomadaire, j\'enregistre le point du projet :nom avec la note :note')]
    public function jEnregistreLePoint(string $nom, string $note): void
    {
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projet($nom) . '/points-hebdo', json: json_encode(['synthese' => $note, 'statutGlobal' => 'vert', 'cotations' => $this->cotations('vert')], JSON_THROW_ON_ERROR));
        $this->corps = $this->navigateur->reponseJson();
    }

    #[When('sur le point hebdomadaire, j\'enregistre le point du projet :nom avec le statut :statut, les axes verts et sans justification')]
    public function jEnregistreAvecAxesVerts(string $nom, string $statut): void
    {
        $this->enregistrer($nom, $statut, $this->cotations('vert'), null);
    }

    #[When('sur le point hebdomadaire, j\'enregistre le point du projet :nom avec le statut :statut, les axes verts et la justification :justification')]
    public function jEnregistreAvecAxesVertsJustifie(string $nom, string $statut, string $justification): void
    {
        $this->enregistrer($nom, $statut, $this->cotations('vert'), $justification);
    }

    #[When('sur le point hebdomadaire, j\'enregistre le point du projet :nom avec le statut :statut, l\'axe :axe rouge et la justification :justification')]
    public function jEnregistreAvecUnAxeRougeJustifie(string $nom, string $statut, string $axe, string $justification): void
    {
        $this->enregistrer($nom, $statut, $this->cotations('vert', $axe), $justification);
    }

    #[When('sur le point hebdomadaire, j\'enregistre le point du projet :nom avec le statut :statut, l\'axe :axe rouge et sans justification')]
    public function jEnregistreAvecUnAxeRougeSansJustification(string $nom, string $statut, string $axe): void
    {
        $this->enregistrer($nom, $statut, $this->cotations('vert', $axe), null);
    }

    #[Then('sur le point hebdomadaire, le point enregistré porte :nombre cotations avec leur tendance')]
    public function lePointPorteLesCotations(int $nombre): void
    {
        $cotations = $this->corps['cotations'] ?? null;
        Verifier::vrai(\is_array($cotations) && \count($cotations) === $nombre, 'Cotations du point.');
        foreach (\is_array($cotations) ? $cotations : [] as $cotation) {
            Verifier::vrai(\is_array($cotation) && \is_string($cotation['tendance'] ?? null), 'Chaque cotation a sa tendance.');
        }
    }

    #[Then('sur le point hebdomadaire, le message désigne le champ :champ')]
    public function leMessageDesigneLeChamp(string $champ): void
    {
        $detail = $this->corps['detail'] ?? null;
        Verifier::vrai(\is_string($detail) && str_contains($detail, '« ' . $champ . ' »'), 'Le message désigne le champ ' . $champ . '.');
    }

    #[Then('sur le point hebdomadaire, le statut saisi est :saisi et le statut affiché est :affiche')]
    public function lesStatuts(string $saisi, string $affiche): void
    {
        Verifier::egal([$saisi, $affiche], [$this->corps['statutGlobal'] ?? null, $this->corps['statutAffiche'] ?? null], 'Statuts du point.');
    }

    #[Then('sur le point hebdomadaire, la note reprise est :note')]
    public function laNoteReprise(string $note): void
    {
        $valeurs = $this->corps['valeurs'] ?? null;
        Verifier::egal($note, \is_array($valeurs) ? $valeurs['synthese'] : null, 'Note reprise de la semaine précédente.');
    }

    #[Then('sur le point hebdomadaire, aucune valeur précédente n\'est reprise')]
    public function aucuneValeurPrecedente(): void
    {
        Verifier::egal(null, $this->corps['precedent'] ?? null, 'Point précédent.');
        $valeurs = $this->corps['valeurs'] ?? null;
        Verifier::egal([null, null, null], \is_array($valeurs) ? [$valeurs['synthese'] ?? null, $valeurs['statutGlobal'] ?? null, $valeurs['cotations'] ?? null] : 'absent', 'Valeurs préremplies.');
    }

    #[Then('sur le point hebdomadaire, les chiffres préremplis sont :consomme, :reste et :atterrissage')]
    public function lesChiffresPrerempli(string $consomme, string $reste, string $atterrissage): void
    {
        Verifier::egal(['consomme' => $consomme, 'resteAFaire' => $reste, 'atterrissage' => $atterrissage], $this->corps['chiffres'] ?? null, 'Chiffres importés.');
    }

    #[Then('sur le point hebdomadaire, le refus cite le point existant')]
    public function leRefusCiteLePointExistant(): void
    {
        $id = $this->connexion->fetchOne('SELECT id FROM point_hebdo');
        $detail = $this->corps['detail'] ?? null;
        Verifier::vrai(\is_string($id) && \is_string($detail) && str_contains($detail, $id), 'Le refus cite le point existant.');
    }

    #[Then('sur le point hebdomadaire, le projet :nom compte :nombre point(s)')]
    public function leProjetCompte(string $nom, int $nombre): void
    {
        $total = $this->connexion->fetchOne('SELECT COUNT(*) FROM point_hebdo WHERE projet_id = :p', ['p' => $this->projet($nom)]);
        Verifier::egal($nombre, \is_numeric($total) ? (int) $total : -1, 'Points du projet.');
    }

    /**
     * @param list<array{axe: string, niveau: string, tendance: string}> $cotations
     * @param array<string, mixed>                                        $jalon
     */
    private function enregistrer(string $nom, string $statut, array $cotations, ?string $justification, array $jalon = []): void
    {
        $corps = ['statutGlobal' => $statut, 'cotations' => $cotations] + (null === $justification ? [] : ['justification' => $justification]) + $jalon;
        $this->navigateur->appeler('POST', '/api/v1/projets/' . $this->projet($nom) . '/points-hebdo', json: json_encode($corps, JSON_THROW_ON_ERROR));
        $this->corps = $this->navigateur->reponseJson();
    }

    /** @return list<array{axe: string, niveau: string, tendance: string}> quatre axes au niveau donné, un axe au rouge si demandé */
    private function cotations(string $niveau, ?string $axeRouge = null): array
    {
        return array_map(static fn(string $axe): array => ['axe' => $axe, 'niveau' => $axe === $axeRouge ? 'rouge' : $niveau, 'tendance' => 'stable'], ['delais', 'perimetre_qualite', 'budget', 'relation_client']);
    }

    /** Une date relative au lundi de la semaine courante : les scénarios ne dépendent pas du jour où ils tournent. */
    private function dans(int $jours): string
    {
        return (new \DateTimeImmutable('monday this week', new \DateTimeZone('Europe/Paris')))->modify('+' . $jours . ' days')->format('Y-m-d');
    }

    #[When('sur le point hebdomadaire, j\'ouvre l\'écran du projet :nom')]
    public function jOuvreLEcran(string $nom): void
    {
        $this->navigateur->appeler('GET', '/projets/' . $this->projet($nom) . '/point-hebdomadaire');
        $this->ecran = $this->navigateur->client()->getCrawler();
    }

    #[When('sur le point hebdomadaire, je publie à l\'écran avec le statut :statut, l\'axe :axe rouge et sans justification')]
    public function jePublieAvecUnAxeRouge(string $statut, string $axe): void
    {
        $this->publierALEcran(['statutGlobal' => $statut, 'niveaux.' . $axe => 'rouge']);
    }

    #[When('sur le point hebdomadaire, je publie à l\'écran avec le statut :statut et la justification :justification')]
    public function jePublieAvecJustification(string $statut, string $justification): void
    {
        $this->publierALEcran(['statutGlobal' => $statut, 'justification' => $justification]);
    }

    #[When('sur le point hebdomadaire, je publie à l\'écran sans rien changer')]
    public function jePublieSansRienChanger(): void
    {
        $this->publierALEcran([]);
    }

    #[Then('sur le point hebdomadaire, l\'écran reprend la note :note')]
    public function lEcranReprendLaNote(string $note): void
    {
        Verifier::egal($note, trim($this->ecran()->filter('textarea#synthese')->text()), 'Note reprise à l\'écran.');
    }

    #[Then('sur le point hebdomadaire, l\'écran propose le point existant à la place du formulaire')]
    public function lEcranProposeLePointExistant(): void
    {
        Verifier::vrai(1 === \count($this->ecran()->filter('[data-point-existant]')) && 0 === \count($this->ecran()->filter('[data-publier]')), 'Le point existant remplace le formulaire.');
    }

    #[Then('sur le point hebdomadaire, l\'écran désigne le champ :champ')]
    public function lEcranDesigneLeChamp(string $champ): void
    {
        Verifier::vrai(1 === \count($this->ecran()->filter('[data-erreur=' . $champ . ']')), 'Un message est rattaché au champ ' . $champ . '.');
    }

    #[Then('sur le point hebdomadaire, l\'écran annonce le statut affiché :statut')]
    public function lEcranAnnonceLeStatutAffiche(string $statut): void
    {
        Verifier::egal($statut, $this->ecran()->filter('[data-statut-affiche]')->attr('data-statut-affiche'), 'Statut affiché.');
    }

    #[Then('sur le point hebdomadaire, l\'écran annonce le rouge imposé')]
    public function lEcranAnnonceLeRougeImpose(): void
    {
        Verifier::vrai(1 === \count($this->ecran()->filter('[data-seuil-critique]')), 'Le rouge imposé est annoncé.');
    }

    #[Then('sur le point hebdomadaire, l\'écran désactive la confiance avec l\'explication :motif')]
    public function lEcranDesactiveLaConfiance(string $motif): void
    {
        $confiance = $this->ecran()->filter('fieldset[data-confiance]');
        Verifier::vrai(null !== $confiance->attr('disabled') && str_contains($confiance->text(), $motif), 'La confiance est désactivée avec « ' . $motif . ' ».');
    }

    /** @param array<string, string> $modifies */
    private function publierALEcran(array $modifies): void
    {
        ComposantLive::appeler($this->navigateur->client(), $this->ecran(), 'publier', $modifies, 'PointHebdo');
        $this->ecran = new Crawler((string) $this->navigateur->reponse()->getContent());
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
