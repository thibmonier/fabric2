<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Acces\Domain\Role;
use App\Statistiques\Application\ConsulterDashboardProjets\ColonneProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\ConsulterDashboardProjets;
use App\Statistiques\Application\ConsulterDashboardProjets\ConsulterDashboardProjetsHandler;
use App\Statistiques\Application\ConsulterDashboardProjets\DashboardProjets;
use App\Statistiques\Application\TendancesAtterrissageHandler;
use App\Statistiques\Domain\DonneesProjets;
use App\Statistiques\Domain\FiltresProjets;
use App\Statistiques\Domain\ProjetDashboard;
use App\Statistiques\Domain\ProjetFinance;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SanteProjet;
use App\Statistiques\Domain\TendancesLecture;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use App\Tests\Support\Statistiques\ProjetsDashboardEnMemoire;
use App\Tests\Support\Statistiques\SeuilDeriveEnMemoire;
use PHPUnit\Framework\TestCase;

// US-057 : requête ConsulterDashboardProjets (CA-1, CA-2, CA-4, CA-5, CA-7). Horloge fixe : lundi 28/12/2026.
// Tous vendus 100 j pour 100 000 € (marge vendue 40 %). A : critique, +12,5 %, marge à terminaison 55 % ; B : à surveiller, +5 %, 58 % ; C : sous contrôle, −10 %, 64 % ; D : jamais évalué, sans reste à faire.
final class ConsulterDashboardProjetsHandlerTest extends TestCase
{
    public function testCA1LesTuilesDisentLaSanteLAtterrissageTotalFaceAuVenduEtLesMarges(): void
    {
        $d = $this->consulter();

        self::assertSame([1, 1, 1, 1], [$d->repartition->critiques, $d->repartition->aSurveiller, $d->repartition->sousControle, $d->repartition->nonEvalues]);
        self::assertSame(['307.50', '300.00', 1, '2.50'], [$d->atterrissage->atterrissage?->enTexte(), $d->atterrissage->vendu?->enTexte(), $d->atterrissage->sansResteAFaire, $d->deriveTotale]);
        self::assertSame(['5.00', '10.00'], [$d->seuils->orange->enTexte(), $d->seuils->rouge->enTexte()]);
        self::assertNotNull($d->margeATerminaison);
        self::assertNotNull($d->margeVendue);
    }

    public function testCA2LesLignesSontTrieesParDeriveDecroissanteEtUneDeriveAbsenteResteEnDernier(): void
    {
        self::assertSame(['A', 'B', 'C', 'D'], $this->noms($this->consulter()));
        self::assertSame(['C', 'B', 'A', 'D'], $this->noms($this->consulter(new ConsulterDashboardProjets(FiltresProjets::depuis(null, null, null, null), ColonneProjets::Derive, false))));
    }

    public function testLeTriParNomCroissantRangeLesProjetsParOrdreAlphabetique(): void
    {
        $d = $this->consulter(new ConsulterDashboardProjets(FiltresProjets::depuis(null, null, null, null), ColonneProjets::Nom, false));

        self::assertSame(['A', 'B', 'C', 'D'], $this->noms($d));
    }

    public function testCA4UneLigneCommuniqueLesChiffresDuTableauEtLaTendance(): void
    {
        $ligne = $this->consulter()->lignes[0];

        self::assertSame(['A', 'Client', 'camille-cp', 'forfait', SanteProjet::Critique], [$ligne->nom, $ligne->client, $ligne->chefProjet, $ligne->type, $ligne->sante]);
        self::assertSame(['100.00', '50.00', '62.50', '112.50', '12.50', '55.00'], [$ligne->vendu->enTexte(), $ligne->consomme->enTexte(), $ligne->resteAFaire?->enTexte(), $ligne->atterrissage?->enTexte(), $ligne->derive, $ligne->margeFinale?->enTexte()]);
        self::assertCount(8, $ligne->tendance);
    }

    public function testCA5LeDirecteurVoitLesMargesEtLeNuage(): void
    {
        $d = $this->consulter();

        self::assertNull($d->masque);
        self::assertCount(3, $d->nuage);
    }

    public function testCA2LesProjetsAbsentsDuNuageSontNommesAvecLaRaison(): void
    {
        $d = $this->consulter();

        self::assertSame([['D', 'dérive inconnue et marge non calculée']], array_map(static fn($h): array => [$h->nom, $h->raison], $d->horsNuage));
        self::assertSame(count($d->lignes), count($d->nuage) + count($d->horsNuage));
    }

    public function testCA2CoutsMasquesAucunProjetAbsentNEstIndiquePourNeRienDeduire(): void
    {
        $d = $this->consulter(null, new MasquageEnMemoire(Role::Administrateur));

        self::assertSame([], $d->horsNuage);
    }

    public function testCA5CoutsMasquesAucuneMargeNiTotalNiTriNiPointNeSortent(): void
    {
        $d = $this->consulter(new ConsulterDashboardProjets(FiltresProjets::depuis(null, null, null, null), ColonneProjets::MargeFinale, true), new MasquageEnMemoire(Role::Administrateur));

        self::assertNotNull($d->masque);
        self::assertNull($d->margeATerminaison);
        self::assertNull($d->margeVendue);
        self::assertSame([], $d->nuage);
        foreach ($d->lignes as $ligne) {
            self::assertNull($ligne->margeFinale);
            self::assertNull($ligne->margeVendue);
        }
        // Trier par marge dirait l'ordre des marges : le tri retombe sur la dérive.
        self::assertSame(ColonneProjets::Derive, $d->tri);
        self::assertSame(['A', 'B', 'C', 'D'], $this->noms($d));
        self::assertSame('2.50', $d->deriveTotale, 'La dérive n\'est pas un coût : elle reste visible.');
    }

    public function testCA7AucunProjetActifNeDitRienJamaisZero(): void
    {
        $d = $this->handler(new DonneesProjets([], 0))(new ConsulterDashboardProjets(FiltresProjets::depuis(null, null, null, null)));

        self::assertSame([], $d->lignes);
        self::assertSame(0, $d->repartition->total());
        self::assertNull($d->atterrissage->atterrissage);
        self::assertNull($d->deriveTotale);
        self::assertNull($d->margeATerminaison);
        self::assertSame([], $d->nuage);
    }

    public function testLesFiltresSontTransmisAuPortEtLesListesDesFiltresVientDeLaLecture(): void
    {
        $lecture = new ProjetsDashboardEnMemoire($this->donnees(), [], ['alex-cp']);
        $filtres = FiltresProjets::depuis('critique', 'forfait', null, 'camille-cp');

        $this->handlerAvec($lecture)(new ConsulterDashboardProjets($filtres));

        self::assertSame($filtres, $lecture->derniersFiltres);
        self::assertSame(['alex-cp'], $this->handlerAvec($lecture)->chefsDeProjet());
    }

    private function consulter(?ConsulterDashboardProjets $requete = null, ?MasquageEnMemoire $masquage = null): DashboardProjets
    {
        return $this->handler($this->donnees(), $masquage)($requete ?? new ConsulterDashboardProjets(FiltresProjets::depuis(null, null, null, null)));
    }

    private function handler(DonneesProjets $donnees, ?MasquageEnMemoire $masquage = null): ConsulterDashboardProjetsHandler
    {
        return $this->handlerAvec(new ProjetsDashboardEnMemoire($donnees), $masquage);
    }

    private function handlerAvec(ProjetsDashboardEnMemoire $lecture, ?MasquageEnMemoire $masquage = null): ConsulterDashboardProjetsHandler
    {
        $horloge = new HorlogeFixe();
        $tendances = new TendancesAtterrissageHandler(new class implements TendancesLecture {
            public function atterrissages(array $projetIds, array $jours): array
            {
                return [];
            }
        }, $horloge);

        return new ConsulterDashboardProjetsHandler($lecture, new SeuilDeriveEnMemoire(), $tendances, $masquage ?? new MasquageEnMemoire(Role::Directeur), $horloge);
    }

    private function donnees(): DonneesProjets
    {
        return new DonneesProjets([
            $this->projet('D', null, '10', null, '1000'),
            $this->projet('C', SanteProjet::SousControle, '40', '50', '16000'),
            $this->projet('B', SanteProjet::ASurveiller, '40', '65', '16000'),
            $this->projet('A', SanteProjet::Critique, '50', '62.5', '20000'),
        ], 4);
    }

    /** Marge à terminaison = contrat − coût consommé − reste valorisé au coût moyen du consommé ; le coût prévu (60 000 €) fixe la marge vendue. */
    private function projet(string $nom, ?SanteProjet $sante, string $consomme, ?string $reste, string $coutConsomme): ProjetDashboard
    {
        return new ProjetDashboard($nom, $nom, 'Client', 'camille-cp', 'forfait', $sante, new ProjetFinance($nom, $nom, 'Client', Quantite::depuis('100000'), Quantite::depuis('100'), Quantite::depuis('60000'), Quantite::zero(), Quantite::depuis($consomme), null === $reste ? null : Quantite::depuis($reste), Quantite::depuis($coutConsomme), Quantite::zero(), null), null);
    }

    /** @return list<string> */
    private function noms(DashboardProjets $d): array
    {
        return array_map(static fn($l): string => $l->nom, $d->lignes);
    }
}
