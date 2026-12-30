<?php

declare(strict_types=1);

namespace App\Tests\Support\Projet;

use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** Client PSR-18 qui garde la requête reçue et répond toujours la même chose : aucun accès réseau. */
final class TransportFactice implements ClientInterface
{
    public ?RequestInterface $requete = null;
    public int $appels = 0;

    public function __construct(private readonly int $statut, private readonly string $corps) {}

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $this->requete = $request;
        ++$this->appels;
        $fabrique = new Psr17Factory();

        return $fabrique->createResponse($this->statut)->withHeader('content-type', 'application/json')->withBody($fabrique->createStream($this->corps));
    }
}
