<?php

declare(strict_types=1);

namespace App\Tests\Unit\Statistiques\Application;

use App\Acces\Domain\PolitiqueMasquage;
use App\Acces\Domain\Role;
use App\Statistiques\Application\IndicateursProjet;
use App\Statistiques\Application\IndicateursProjetHandler;
use App\Statistiques\Application\RecalculerFaitsHandler;
use App\Statistiques\Domain\ContratProjet;
use App\Statistiques\Domain\CoutConsomme;
use App\Statistiques\Domain\Quantite;
use App\Statistiques\Domain\SommesFaits;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Statistiques\ContratsEnMemoire;
use App\Tests\Support\Statistiques\CoutsEnMemoire;
use App\Tests\Support\Statistiques\FaitsEnMemoire;
use App\Tests\Support\Statistiques\MasquageEnMemoire;
use App\Tests\Support\Statistiques\SourceFaitsEnMemoire;
use PHPUnit\Framework\TestCase;

/**
 * US-008 CA-4, NFR-012 : attaques par différence contre le coût d'une personne.
 *
 * Chaque test lance d'abord l'attaque contre une lecture SANS masquage (seuil 1, le chef de projet voit tout) pour prouver
 * qu'elle réussit, puis contre la lecture réelle (seuil 3) pour prouver qu'elle échoue. Sans le masquage, ces tests échouent.
 *
 * Personnes fictives : X coûte 300 €/j, Y 500 €/j, Z 700 €/j, W 900 €/j ; chacune a travaillé 10 j sur le projet où elle figure.
 */
final class DeductionCoutIndividuelTest extends TestCase
{
    private const string TROIS = '0194f1c2-0001-7000-8000-00000000000a';
    private const string DEUX = '0194f1c2-0001-7000-8000-00000000000b';
    private const string QUATRE = '0194f1c2-0001-7000-8000-00000000000c';
    private const int MONTANT = 100000;

    private SourceFaitsEnMemoire $source;
    private ContratsEnMemoire $contrats;
    private CoutsEnMemoire $couts;

    protected function setUp(): void
    {
        $this->source = new SourceFaitsEnMemoire();
        $this->contrats = new ContratsEnMemoire();
        $this->couts = new CoutsEnMemoire();
        // Trois projets de même montant ; le reste à faire est nul pour que seule la différence des coûts consommés joue.
        $this->projet(self::TROIS, 30, 15000, 3);   // X + Y + Z = 10 × (300 + 500 + 700)
        $this->projet(self::DEUX, 20, 8000, 2);     // X + Y = 10 × (300 + 500)
        $this->projet(self::QUATRE, 40, 24000, 4);  // X + Y + Z + W = 10 × (300 + 500 + 700 + 900)
    }

    public function testDeuxProjetsDontUnSurDeuxPersonnesRevelentLeCoutDeLaTroisiemePersonneSansMasquage(): void
    {
        $sansMasquage = $this->lecteur(seuil: 1);

        // marge à terminaison = (montant − coût) / montant : (92 % − 85 %) × 100 000 = 7 000 € = 10 j de Z
        $coutDeZ = $this->coutParDifference($sansMasquage, self::DEUX, self::TROIS);

        self::assertSame(7000, $coutDeZ, 'Sans masquage, la différence de deux projets donne le coût de 10 j de Z.');
    }

    public function testLeMasquageEmpecheLaDeductionParDifferenceEntreDeuxProjets(): void
    {
        $reelle = $this->lecteur(seuil: 3);

        self::assertNull($this->coutParDifference($reelle, self::DEUX, self::TROIS), 'Le projet de 2 personnes est masqué : rien à soustraire.');
        self::assertNull($reelle(self::DEUX)->margeATerminaison->valeur);
        self::assertSame([null, null, null, null], array_values($reelle(self::DEUX)->margeATerminaison->termes));
    }

    public function testUnProjetDeQuatrePersonnesMoinsUnProjetDeTroisRevelaitLeCoutDeLaQuatriemeSansSeuilPlusEleve(): void
    {
        // Seuil 3 : 3 et 4 personnes sont visibles, et leur différence (9 000 € = 10 j de W) est déductible. Ce cas montre la limite
        // assumée du seuil par personnes (« shortcut » de la politique) : il est documenté, pas masqué, au prototype.
        $reelle = $this->lecteur(seuil: 3);

        self::assertSame(9000, $this->coutParDifference($reelle, self::TROIS, self::QUATRE));
        // …et un seuil de 5 personnes (à la main de la finance, D5) ferme aussi ce cas.
        self::assertNull($this->coutParDifference($this->lecteur(seuil: 5), self::TROIS, self::QUATRE));
    }

    public function testUneAutreLectureNeLivrePasLeCoutDuConsommeQuandLeResteAFaireManque(): void
    {
        $this->source->avec(self::DEUX, new SommesFaits(Quantite::depuis('20'), null));
        $reelle = $this->lecteur(seuil: 3);

        $termes = $reelle(self::DEUX)->margeATerminaison->termes;

        self::assertNull($termes['cout_consomme'], 'Même sans marge calculable, le coût du consommé de 2 personnes ne sort pas.');
        // sans masquage ce coût sort : 10 × (300 + 500) = 8 000 € = 20 j × 400 €/j
        self::assertSame('8000.00', $this->lecteur(seuil: 1)(self::DEUX)->margeATerminaison->termes['cout_consomme']);
    }

    public function testLeDeuxiemeCoutDeLaSerieDeLecturesNEstPasPlusLisibleQueLePremier(): void
    {
        // Deux lectures du même projet de 2 personnes (avant/après une saisie de reste à faire) : toutes deux masquées.
        $reelle = $this->lecteur(seuil: 3);
        $avant = $reelle(self::DEUX);
        $this->source->avec(self::DEUX, new SommesFaits(Quantite::depuis('20'), Quantite::depuis('5')));
        $apres = $reelle(self::DEUX);

        self::assertNull($avant->margeATerminaison->valeur);
        self::assertNull($apres->margeATerminaison->valeur);
        self::assertSame($avant->margeATerminaison->termes, $apres->margeATerminaison->termes);
    }

    public function testLeDirecteurVoitToujoursLesValeurs(): void
    {
        $directeur = $this->lecteur(seuil: 3, role: Role::Directeur);

        self::assertSame(7000, $this->coutParDifference($directeur, self::DEUX, self::TROIS));
    }

    /** L'attaque : la différence de deux marges à terminaison du même montant donne un coût individuel ; nul si une marge est masquée. */
    /** @param \Closure(string): IndicateursProjet $lecteur */
    private function coutParDifference(\Closure $lecteur, string $petit, string $grand): ?int
    {
        $margePetit = $lecteur($petit)->margeATerminaison->valeur;
        $margeGrand = $lecteur($grand)->margeATerminaison->valeur;
        if (null === $margePetit || null === $margeGrand) {
            return null;
        }

        return (int) round((((float) $margePetit) - ((float) $margeGrand)) / 100 * self::MONTANT);
    }

    /** @return \Closure(string): IndicateursProjet */
    private function lecteur(int $seuil, Role $role = Role::ChefDeProjet): \Closure
    {
        $handler = new IndicateursProjetHandler(
            new RecalculerFaitsHandler($this->source, new FaitsEnMemoire()),
            $this->contrats,
            $this->couts,
            new MasquageEnMemoire($role, new PolitiqueMasquage($seuil)),
            new HorlogeFixe(),
            '5.00',
        );

        return static fn(string $projet): IndicateursProjet => $handler($projet);
    }

    private function projet(string $id, int $joursConsommes, int $coutConsomme, int $personnes): void
    {
        $this->source->avec($id, new SommesFaits(Quantite::depuis((string) $joursConsommes), Quantite::zero()));
        $this->contrats->avec($id, new ContratProjet(Quantite::depuis('200'), (string) self::MONTANT, null, Quantite::depuis('70000'), null));
        $this->couts->avec($id, new CoutConsomme(Quantite::depuis((string) $coutConsomme), $personnes));
    }
}
