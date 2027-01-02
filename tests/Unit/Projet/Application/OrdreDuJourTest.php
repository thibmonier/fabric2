<?php

declare(strict_types=1);

namespace App\Tests\Unit\Projet\Application;

use App\Projet\Application\PreparerPoint\OrdreDuJour;
use PHPUnit\Framework\TestCase;

// US-070 : le texte de la note publiée porte le titre, les éléments retenus tels que corrigés et la source de chacun.
final class OrdreDuJourTest extends TestCase
{
    public function testLeTexteCommenceParLeTitreEtListeChaqueElementAvecSaSource(): void
    {
        $texte = OrdreDuJour::texte([
            ['type' => 'decision', 'texte' => 'Choisir le fournisseur', 'sourceType' => 'note', 'sourceDate' => '10/12', 'sourceAuteur' => 'Camille', 'sourceLibelle' => ''],
            ['type' => 'risque', 'texte' => 'Suivre le retard', 'sourceType' => 'risque', 'sourceDate' => '', 'sourceAuteur' => '', 'sourceLibelle' => 'Retard de livraison'],
        ]);

        self::assertSame(
            "Ordre du jour du point CP / DP\n- Décision : Choisir le fournisseur (source : note du 10/12, Camille)\n- Risque : Suivre le retard (source : risque « Retard de livraison »)",
            $texte,
        );
    }

    public function testUneSourceSansDateNiAuteurResteLisible(): void
    {
        $texte = OrdreDuJour::texte([['type' => 'point', 'texte' => 'À voir', 'sourceType' => 'note', 'sourceDate' => '', 'sourceAuteur' => '', 'sourceLibelle' => '']]);

        self::assertStringEndsWith('- Point : À voir (source : note)', $texte);
    }

    public function testLesSautsDeLigneDUnTexteCorrigeSontAplatis(): void
    {
        $texte = OrdreDuJour::texte([['type' => 'point', 'texte' => "Deux\nlignes", 'sourceType' => 'note', 'sourceDate' => '', 'sourceAuteur' => '', 'sourceLibelle' => '']]);

        self::assertStringContainsString('- Point : Deux lignes (', $texte);
    }
}
