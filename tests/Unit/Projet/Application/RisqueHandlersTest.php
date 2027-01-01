<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\Risques\CloreRisque;
use App\Projet\Application\Risques\CloreRisqueHandler;
use App\Projet\Application\Risques\DeclarerRisque;
use App\Projet\Application\Risques\DeclarerRisqueHandler;
use App\Projet\Application\Risques\ListerRisquesHandler;
use App\Projet\Application\Risques\ModifierRisque;
use App\Projet\Application\Risques\ModifierRisqueHandler;
use App\Projet\Domain\ChampsInvalides;
use App\Projet\Domain\Risque;
use App\Projet\Domain\RisqueInconnu;
use App\Projet\Domain\StatutRisque;
use App\Tests\Support\Integration\HorlogeFixe;
use App\Tests\Support\Projet\RisquesEnMemoire;
use App\Tests\Support\Projet\TransactionDirecte;
use PHPUnit\Framework\TestCase;

// US-060 : déclarer (CA-1), quatrième risque (CA-2), champs obligatoires (CA-3), clore (CA-5), pas d'IDOR (CA-6 côté application).
final class RisqueHandlersTest extends TestCase
{
    private const string PROJET = '0194f1c2-0001-7000-8000-000000000001';
    private const string AUTRE = '0194f1c2-0001-7000-8000-000000000002';

    private RisquesEnMemoire $base;
    private HorlogeFixe $horloge;

    protected function setUp(): void
    {
        $this->base = new RisquesEnMemoire();
        $this->horloge = new HorlogeFixe(new \DateTimeImmutable('2027-01-04T10:00:00+01:00'));
    }

    public function testUnRisqueCompletEstDeclareAvecSonAuteurEtLHeure(): void
    {
        $risque = $this->declarer(self::PROJET, 'Prestataire');

        self::assertSame(['Prestataire', 'camille-cp', StatutRisque::Ouvert], [$risque->libelle, $risque->creePar, $risque->statut]);
        self::assertEquals($this->horloge->instant, $risque->creeLe);
        self::assertSame([$risque->id => $risque], $this->base->risques);
    }

    public function testLeProjetEstVerrouilleAvantDeCompterLePlafond(): void
    {
        $this->declarer(self::PROJET, 'Un');

        self::assertSame([self::PROJET], $this->base->verrous);
    }

    public function testUnQuatriemeRisqueOuvertEstRefuseEtRienNEstEnregistre(): void
    {
        foreach (['Un', 'Deux', 'Trois'] as $libelle) {
            $this->declarer(self::PROJET, $libelle);
        }
        $this->declarer(self::AUTRE, 'Autre projet');

        try {
            $this->declarer(self::PROJET, 'Quatre');
            self::fail('Le quatrième risque ouvert doit être refusé.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['risques' => 'Trois risques majeurs au plus : clos ou modifie l\'un d\'eux'], $erreur->erreurs);
        }
        self::assertCount(4, $this->base->risques);
    }

    public function testUnRisqueClosLibereUnePlace(): void
    {
        $premier = $this->declarer(self::PROJET, 'Un');
        $this->declarer(self::PROJET, 'Deux');
        $this->declarer(self::PROJET, 'Trois');
        (new CloreRisqueHandler($this->base, $this->horloge))(new CloreRisque(self::PROJET, $premier->id));

        $quatre = $this->declarer(self::PROJET, 'Quatre');

        self::assertSame('Quatre', $this->base->risques[$quatre->id]->libelle);
    }

    public function testToutesLesErreursDeChampsSontRenduesEnsembleSansEnregistrer(): void
    {
        try {
            (new DeclarerRisqueHandler($this->base, new TransactionDirecte(), $this->horloge))(new DeclarerRisque(self::PROJET, '', '', '', '', '', 'camille-cp'));
            self::fail('Une saisie vide doit être refusée.');
        } catch (ChampsInvalides $erreur) {
            self::assertSame(['libelle', 'gravite', 'action', 'responsable', 'echeance'], array_keys($erreur->erreurs));
        }
        self::assertSame([], $this->base->risques);
    }

    public function testModifierChangeLeRisqueDuProjetEtPasCeluiDUnAutre(): void
    {
        $risque = $this->declarer(self::PROJET, 'Prestataire');

        $modifie = (new ModifierRisqueHandler($this->base))(new ModifierRisque(self::PROJET, $risque->id, 'Autre', 'elevee', 'Autre action', 'Alex', '05/02/2027'));

        self::assertSame(['Autre', 'Alex'], [$modifie->libelle, $modifie->responsable]);
        self::assertSame($modifie, $this->base->risques[$risque->id]);
        $this->expectException(RisqueInconnu::class);
        (new ModifierRisqueHandler($this->base))(new ModifierRisque(self::AUTRE, $risque->id, 'Piraté', 'faible', 'x', 'x', '05/02/2027'));
    }

    public function testModifierAvecUnChampInvalideNeChangeRien(): void
    {
        $risque = $this->declarer(self::PROJET, 'Prestataire');

        try {
            (new ModifierRisqueHandler($this->base))(new ModifierRisque(self::PROJET, $risque->id, '', 'elevee', 'Autre action', 'Alex', '05/02/2027'));
            self::fail('Un libellé vide doit être refusé.');
        } catch (ChampsInvalides) {
        }
        self::assertSame($risque, $this->base->risques[$risque->id]);
    }

    public function testCloreDateLaClotureEtUnRisqueDUnAutreProjetEstInconnu(): void
    {
        $risque = $this->declarer(self::PROJET, 'Prestataire');
        try {
            (new CloreRisqueHandler($this->base, $this->horloge))(new CloreRisque(self::AUTRE, $risque->id));
            self::fail('Clore le risque d\'un autre projet doit échouer.');
        } catch (RisqueInconnu) {
        }
        self::assertTrue($this->base->risques[$risque->id]->estOuvert());

        (new CloreRisqueHandler($this->base, $this->horloge))(new CloreRisque(self::PROJET, $risque->id));

        self::assertSame(StatutRisque::Clos, $this->base->risques[$risque->id]->statut);
        self::assertEquals($this->horloge->instant, $this->base->risques[$risque->id]->closLe);
    }

    public function testUnRisqueInexistantEstInconnu(): void
    {
        $this->expectException(RisqueInconnu::class);

        (new CloreRisqueHandler($this->base, $this->horloge))(new CloreRisque(self::PROJET, 'inexistant'));
    }

    public function testListerDitLesJoursDeRetardEtLePlafondAtteint(): void
    {
        $this->declarer(self::PROJET, 'Échu', '02/01/2027');
        $this->declarer(self::PROJET, 'À venir', '29/01/2027');
        $this->declarer(self::AUTRE, 'Ailleurs', '02/01/2027');

        $liste = (new ListerRisquesHandler($this->base, $this->horloge))(self::PROJET);

        self::assertSame(['Échu', 'À venir'], array_map(static fn($s): string => $s->risque->libelle, $liste->risques));
        self::assertSame([2, null], array_map(static fn($s): ?int => $s->joursDeRetard, $liste->risques));
        self::assertFalse($liste->plafondAtteint);
        $this->declarer(self::PROJET, 'Troisième');
        self::assertTrue((new ListerRisquesHandler($this->base, $this->horloge))(self::PROJET)->plafondAtteint);
    }

    public function testSansRisqueLaListeEstVideEtLePlafondNonAtteint(): void
    {
        $liste = (new ListerRisquesHandler($this->base, $this->horloge))(self::PROJET);

        self::assertSame([], $liste->risques);
        self::assertFalse($liste->plafondAtteint);
    }

    private function declarer(string $projet, string $libelle, string $echeance = '29/01/2027'): Risque
    {
        return (new DeclarerRisqueHandler($this->base, new TransactionDirecte(), $this->horloge))(new DeclarerRisque($projet, $libelle, 'moyenne', 'Agir', 'Camille', $echeance, 'camille-cp'));
    }
}
