<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use Symfony\Component\BrowserKit\AbstractBrowser;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Joue le protocole HTTP d'un Live Component comme le fait son contrôleur Stimulus : lit l'état rendu dans la page,
 * envoie `data` (état + champs modifiés) à l'action et renvoie le HTML rendu en retour.
 */
final class ComposantLive
{
    /** @param array<string, string> $modifies champs saisis (propriétés écrivables du composant) */
    public static function appeler(AbstractBrowser $client, Crawler $page, string $action, array $modifies): void
    {
        $noeud = $page->filter('[data-live-props-value]');
        if (0 === \count($noeud)) {
            throw new \LogicException('Aucun Live Component sur la page.');
        }

        $client->request(
            'POST',
            (string) $noeud->attr('data-live-url-value') . '/' . $action,
            ['data' => json_encode(['props' => json_decode((string) $noeud->attr('data-live-props-value'), true, flags: JSON_THROW_ON_ERROR), 'updated' => $modifies], JSON_THROW_ON_ERROR)],
            [],
            ['HTTPS' => 'on', 'HTTP_ACCEPT' => 'application/vnd.live-component+html'],
        );
    }
}
