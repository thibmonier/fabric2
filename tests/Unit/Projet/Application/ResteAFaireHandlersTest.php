<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\ResteAFaire\HistoriqueResteAFaireHandler;
use App\Projet\Application\ResteAFaire\ProjetDuLotHandler;
use App\Projet\Application\ResteAFaire\SaisirResteAFaire;
use App\Projet\Application\ResteAFaire\SaisirResteAFaireHandler;
use App\Projet\Domain\ColonneTri;
use App\Projet\Domain\LotInconnu;
use App\Projet\Domain\ProjetConsomme;
use App\Projet\Domain\ProjetLecture;
use App\Projet\Domain\ResteAFaireInvalide;
use App\Shared\Domain\PerimetreProjets;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\ProjetsModifiesEnMemoire;
use App\Tests\Support\Projet\ResteAFaireEnMemoire;
use App\Tests\Support\Statistiques\RessourcesEnMemoire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// US-007 : saisie historisée (CA-1), historique (CA-2), valeur invalide (CA-4), lot inconnu.
final class ResteAFaireHandlersTest extends TestCase
{
    private const string LOT = '0194f1c2-0002-7000-8000-000000000001';
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';

    private ResteAFaireEnMemoire $base;
    private HorlogeFixe $horloge;
    private ProjetsModifiesEnMemoire $modifies;
    private RessourcesEnMemoire $ressources;

    protected function setUp(): void
    {
        $this->ressources = (new RessourcesEnMemoire())->personne('Julie', 'qa', '2026-12-28')->personne('Marc', 'ux', '2026-12-28');
        $this->base = (new ResteAFaireEnMemoire())->avecLot(self::LOT, self::PROJET);
        $this->horloge = new HorlogeFixe();
        $this->modifies = new ProjetsModifiesEnMemoire();
    }

    public function testLaSaisieEstHistoriseeAvecAuteurEtDate(): void
    {
        $saisie = $this->saisir('12.5', 'camille-cp', 'Reprise du périmètre');

        self::assertSame('12.50', $saisie->jours);
        self::assertSame('camille-cp', $saisie->saisiPar);
        self::assertEquals($this->horloge->instant, $saisie->saisiLe);
        self::assertSame('Reprise du périmètre', $saisie->commentaire);
        self::assertSame(self::LOT, $saisie->lotId);
        self::assertNull($saisie->profilCode);
        self::assertSame([$saisie], $this->base->saisies);
    }

    public function testLaVirgulePeutServirDeSeparateurDecimal(): void
    {
        self::assertSame('12.50', $this->saisir('12,5')->jours);
    }

    public function testUnCommentaireVideOuBlancNEstPasConserve(): void
    {
        self::assertNull($this->saisir('3', commentaire: '   ')->commentaire);
        self::assertNull($this->saisir('3', commentaire: null)->commentaire);
    }

    public function testChaqueSaisieAUnIdentifiantPropre(): void
    {
        self::assertNotSame($this->saisir('1')->id, $this->saisir('2')->id);
    }

    public function testLHistoriqueListeTroisSaisiesLaPlusRecenteEnPremierSansEcrasement(): void
    {
        $this->saisir('30');
        $this->saisir('20');
        $this->saisir('12.5');

        $historique = (new HistoriqueResteAFaireHandler($this->base))(self::LOT);

        self::assertSame(['12.50', '20.00', '30.00'], array_map(static fn($s): string => $s->jours, $historique));
    }

    /** @return iterable<string, array{string}> */
    public static function valeursInvalides(): iterable
    {
        yield 'négatif' => ['-1'];
        yield 'non numérique' => ['abc'];
        yield 'vide' => [''];
        yield 'trois décimales' => ['1.234'];
        yield 'trop grand' => ['100000'];
    }

    #[DataProvider('valeursInvalides')]
    public function testUneValeurInvalideEstRefuseeSurLeChampJoursSansRienEnregistrer(string $jours): void
    {
        try {
            $this->saisir($jours);
            self::fail('Une valeur invalide doit être refusée.');
        } catch (ResteAFaireInvalide $erreur) {
            self::assertSame('jours', $erreur->champ);
            self::assertNotSame('', $erreur->getMessage());
        }

        self::assertSame([], $this->base->saisies);
    }

    // US-016 : une saisie demande le recalcul du projet de son lot ; une saisie refusée n'en demande aucun.
    public function testUneSaisieDemandeLeRecalculDuProjet(): void
    {
        $this->saisir('12.5');
        try {
            $this->saisir('abc');
        } catch (ResteAFaireInvalide) {
        }

        self::assertSame([self::PROJET], $this->modifies->projets);
    }

    public function testUnCommentaireDeSixCentCaracteresEstRefuse(): void
    {
        try {
            $this->saisir('1', commentaire: str_repeat('a', 501));
            self::fail('Un commentaire trop long doit être refusé.');
        } catch (ResteAFaireInvalide $erreur) {
            self::assertSame('commentaire', $erreur->champ);
        }
    }

    public function testUnCommentaireDeCinqCentsCaracteresEstAccepte(): void
    {
        self::assertSame(500, mb_strlen((string) $this->saisir('1', commentaire: str_repeat('é', 500))->commentaire));
    }

    public function testUnLotInconnuEstRefuse(): void
    {
        $this->expectException(LotInconnu::class);

        (new SaisirResteAFaireHandler($this->base, $this->base, $this->horloge, $this->modifies, $this->ressources))(new SaisirResteAFaire('0194f1c2-0002-7000-8000-0000000000ff', '1', null, 'camille-cp'));
    }

    public function testLeProjetDuLotEstLeProjetLu(): void
    {
        $projet = new ProjetConsomme(self::PROJET, 'PRJ', 'Projet', 'Client', 'forfait', 'camille-cp', '0.00');
        $lecture = new class ($projet) implements ProjetLecture {
            public function __construct(private readonly ProjetConsomme $projet) {}

            public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant, ?string $recherche = null): array
            {
                return [];
            }

            public function trouver(string $id): ?ProjetConsomme
            {
                return $id === $this->projet->id ? $this->projet : null;
            }
        };

        self::assertSame($projet, (new ProjetDuLotHandler($this->base, $lecture))(self::LOT));
    }

    public function testLeProjetDUnLotInconnuEstUneErreurMetier(): void
    {
        $lecture = new class implements ProjetLecture {
            public function lister(PerimetreProjets $perimetre, ColonneTri $tri, bool $descendant, ?string $recherche = null): array
            {
                return [];
            }

            public function trouver(string $id): ?ProjetConsomme
            {
                return null;
            }
        };

        $this->expectException(LotInconnu::class);

        (new ProjetDuLotHandler($this->base, $lecture))('0194f1c2-0002-7000-8000-0000000000ff');
    }

    // US-063 CA-1 : une saisie par profil du référentiel s'historise avec son profil.
    public function testUneSaisieParProfilEstHistoriseeAvecSonProfil(): void
    {
        $qa = $this->saisir('24', commentaire: 'Recette', profil: 'qa');
        $ux = $this->saisir('16', profil: ' ux ');

        self::assertSame(['qa', 'ux'], [$qa->profilCode, $ux->profilCode]);
        self::assertSame(['16.00', '24.00'], array_map(static fn($s): string => $s->jours, $this->base->historique(self::LOT)));
    }

    public function testUnProfilVideEquivautASansProfil(): void
    {
        self::assertNull($this->saisir('5', profil: '  ')->profilCode);
    }

    // US-063 CA-7 : profil hors référentiel refusé sur le champ « profil », rien n'est écrit.
    public function testUnProfilHorsReferentielEstRefuseSurLeChampProfil(): void
    {
        try {
            $this->saisir('5', profil: 'astronaute');
            self::fail('Un profil inconnu doit être refusé.');
        } catch (ResteAFaireInvalide $erreur) {
            self::assertSame('profil', $erreur->champ);
        }

        self::assertSame([], $this->base->saisies);
    }

    public function testDesJoursNegatifsAvecUnProfilValideSontRefusesSurLeChampJours(): void
    {
        try {
            $this->saisir('-2', profil: 'qa');
            self::fail('Des jours négatifs doivent être refusés.');
        } catch (ResteAFaireInvalide $erreur) {
            self::assertSame('jours', $erreur->champ);
        }
    }

    private function saisir(string $jours, string $auteur = 'camille-cp', ?string $commentaire = null, ?string $profil = null): \App\Projet\Domain\ResteAFaire
    {
        return (new SaisirResteAFaireHandler($this->base, $this->base, $this->horloge, $this->modifies, $this->ressources))(new SaisirResteAFaire(self::LOT, $jours, $commentaire, $auteur, $profil));
    }
}
