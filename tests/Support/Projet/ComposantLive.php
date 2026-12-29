<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Joue le protocole HTTP d'un Live Component comme le fait son contrôleur Stimulus : lit l'état rendu dans la page,
 * envoie `data` (état + champs modifiés) à l'action et renvoie le HTML rendu en retour.
 */
final class ComposantLive
{
    /**
     * Une action vide rend à nouveau le composant avec les champs modifiés (recherche, filtre), sans action.
     *
     * @param array<string, string> $modifies  champs saisis (propriétés écrivables du composant, `valeurs.<lot>` pour un élément de tableau)
     * @param array<string, string> $arguments arguments de l'action (#[LiveArg])
     */
    public static function appeler(KernelBrowser $client, Crawler $page, string $action, array $modifies, string $composant = 'SaisieResteAFaire', array $arguments = []): void
    {
        $noeud = $page->filter('[data-live-name-value=' . $composant . ']');
        if (0 === \count($noeud)) {
            throw new \LogicException('Aucun Live Component « ' . $composant . ' » sur la page.');
        }

        $client->request(
            'POST',
            (string) $noeud->attr('data-live-url-value') . ('' === $action ? '' : '/' . $action),
            ['data' => json_encode(['props' => json_decode((string) $noeud->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR), 'updated' => $modifies, 'args' => $arguments], JSON_THROW_ON_ERROR)],
            [],
            ['HTTPS' => 'on', 'HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );
    }
}
