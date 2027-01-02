<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Presentation;

use App\Projet\Domain\AffectationSemaine;
use App\Projet\Domain\ConfrontationParProfil;
use App\Projet\Domain\NatureAffectation;
use App\Projet\Domain\ResteAFaire;
use App\Projet\Domain\ResteAFaireParProfil;
use App\Projet\Presentation\Web\ConfrontationAffichee;
use PHPUnit\Framework\TestCase;

// US-063 (CA-2 à CA-5) : la confrontation par profil telle que l'écran la lit, sans décision dans le gabarit (maquette staffing-projet-confrontation-etats).
final class ConfrontationAfficheeTest extends TestCase
{
    public function testChaqueProfilDitSonEcartSigneEtSonStatutEnTexte(): void
    {
        $vue = $this->maquette();

        $backend = $vue->ligne('dev_back');
        self::assertSame(['Dév. back', '62', '40', '10', '50', '−12', 'non_couvert', 'Non couvert', 'manque 12 j sur l\'horizon'], [$backend->libelle, $backend->reste, $backend->ferme, $backend->provisoire, $backend->prevu, $backend->ecart, $backend->statut, $backend->statutTexte, $backend->detail]);
        $frontend = $vue->ligne('dev_front');
        self::assertSame(['+4', 'couvert', 'S8 · 22/02', 'cumul atteint'], [$frontend->ecart, $frontend->statut, $frontend->statutTexte, $frontend->detail]);
        self::assertSame('2027-02-22', $frontend->finResultante);
        self::assertSame(['0', 'couvert', 'S1 · 04/01'], [$vue->ligne('ux')->ecart, $vue->ligne('ux')->statut, $vue->ligne('ux')->statutTexte]);
    }

    public function testUnProfilSansResteAFaireDitNonSaisiSansEcartNiZero(): void
    {
        $qa = $this->maquette()->ligne('qa');

        self::assertNull($qa->reste);
        self::assertNull($qa->ecart);
        self::assertSame(['non_saisi', 'Reste à faire non saisi', 'saisir le reste à faire'], [$qa->statut, $qa->statutTexte, $qa->detail]);
        self::assertSame(['14', '8', '22'], [$qa->ferme, $qa->provisoire, $qa->prevu]);
    }

    public function testLeResteAFaireSansProfilResteSurUneLigneNonVentileeEtLeTotalExclutLesProfilsNonSaisis(): void
    {
        $vue = $this->maquette();

        self::assertSame('28', $vue->nonVentile);
        $total = $vue->total;
        self::assertNotNull($total);
        self::assertSame(['150', '92', '22', '114', '−36', 'non_couvert'], [$total->reste, $total->ferme, $total->provisoire, $total->prevu, $total->ecart, $total->statut]);
    }

    public function testLeGraphiqueDonneUneBarreParProfilAvecLeRepereDuResteAFaireSansLeNonVentile(): void
    {
        $graphique = $this->maquette()->graphique();

        self::assertSame(['Dév. back', 'Dév. front', 'QA', 'UX / UI'], $graphique['categories']);
        self::assertEquals([40, 36, 14, 16], $graphique['ferme']);
        self::assertEquals([10, 12, 8, 0], $graphique['provisoire']);
        self::assertEquals([12, 0, 0, 0], $graphique['manque']);
        self::assertEquals([62, 44, null, 16], $graphique['reperes']);
        self::assertSame(['−12 j · non couvert', '+4 j · couvert', 'reste à faire non saisi', 'couvert juste'], $graphique['annotations']);
    }

    // À 375 px, « reste à faire non saisi » déborde sur la barre voisine : le graphique écrit ces versions courtes, le tableau dessous garde le texte entier.
    public function testLeGraphiqueOffreUneAnnotationCourteParProfilPourLesEcransEtroits(): void
    {
        $graphique = $this->maquette()->graphique();

        self::assertSame(['−12 j', '+4 j', 'non saisi', 'juste'], $graphique['annotationsCourtes']);
    }

    public function testSansAucunResteAFaireNiAffectationRienNEstAConfronter(): void
    {
        $vue = ConfrontationAffichee::depuis(ConfrontationParProfil::calculer(ResteAFaireParProfil::depuis([]), []));

        self::assertSame([], $vue->lignes);
        self::assertNull($vue->total);
        self::assertNull($vue->nonVentile);
        self::assertTrue($vue->estVide());
    }

    private function maquette(): ConfrontationAffichee
    {
        return ConfrontationAffichee::depuis(ConfrontationParProfil::calculer(
            ResteAFaireParProfil::depuis([
                $this->saisie('dev_back', '62'), $this->saisie('dev_front', '44'), $this->saisie('ux', '16'), $this->saisie(null, '28'),
            ]),
            [
                ...$this->affecter('dev_back', '2027-01-04', '40', NatureAffectation::Ferme), ...$this->affecter('dev_back', '2027-01-11', '10', NatureAffectation::Provisoire),
                ...$this->affecter('dev_front', '2027-01-04', '36', NatureAffectation::Ferme), ...$this->affecter('dev_front', '2027-02-22', '12', NatureAffectation::Provisoire),
                ...$this->affecter('qa', '2027-01-04', '14', NatureAffectation::Ferme), ...$this->affecter('qa', '2027-01-11', '8', NatureAffectation::Provisoire),
                ...$this->affecter('ux', '2027-01-04', '16', NatureAffectation::Ferme),
            ],
        ));
    }

    private function saisie(?string $profil, string $jours): ResteAFaire
    {
        return new ResteAFaire(uniqid('s', true), 'lot-' . ($profil ?? 'sans'), $profil, $jours, null, 'camille-cp', new \DateTimeImmutable('2027-01-04T09:00:00+01:00'));
    }

    /** @return list<AffectationSemaine> */
    private function affecter(string $profil, string $lundi, string $jours, NatureAffectation $nature): array
    {
        return [new AffectationSemaine('p', 'c-' . $profil, $profil, $profil, new \DateTimeImmutable($lundi), $jours, $nature)];
    }
}
