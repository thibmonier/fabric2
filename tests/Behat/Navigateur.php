<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use App\Kernel;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\Response;

// Client HTTP partagé par les contextes d'un scénario : le même navigateur sert l'écran et l'API.
final class Navigateur
{
    private KernelBrowser $client;

    public function __construct(KernelBrowser $client)
    {
        $this->client = $client;
        $this->client->followRedirects(false);
    }

    /** L'environnement `test` est celui du noyau Behat ; tout autre demande son propre noyau (ex. prod, CA-4). */
    public function utiliserEnvironnement(string $environnement): void
    {
        if ('test' === $environnement) {
            return;
        }

        // debug=true : le cache de l'environnement est reconstruit quand le code change, sans purge manuelle.
        $this->client = new KernelBrowser(new Kernel($environnement, true));
        $this->client->followRedirects(false);
    }

    /** @param array<string, mixed> $parametres */
    public function appeler(string $methode, string $chemin, array $parametres = [], ?string $json = null): Response
    {
        $serveur = ['HTTPS' => 'on'];
        if (null !== $json) {
            $serveur += ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'];
        } elseif (str_starts_with($chemin, '/api/')) {
            $serveur += ['HTTP_ACCEPT' => 'application/json'];
        }

        $this->client->request($methode, 'https://localhost' . $chemin, $parametres, [], $serveur, $json);

        return $this->reponse();
    }

    public function client(): KernelBrowser
    {
        return $this->client;
    }

    public function reponse(): Response
    {
        return $this->client->getResponse();
    }

    /** @return array<string, mixed> */
    public function reponseJson(): array
    {
        $donnees = json_decode((string) $this->reponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        if (!\is_array($donnees)) {
            throw new \RuntimeException('Un objet JSON est attendu.');
        }

        /** @var array<string, mixed> $donnees */
        return $donnees;
    }
}
