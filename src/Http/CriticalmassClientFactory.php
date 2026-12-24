<?php declare(strict_types=1);

namespace App\Http;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\HandlerStack;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** Every request to criticalmass.in needs the token, reads as well as writes. */
final class CriticalmassClientFactory
{
    public const string TOKEN_HEADER = 'X-Criticalmass-Token';

    public static function create(string $hostname, #[\SensitiveParameter] string $token = '', ?callable $handler = null): Client
    {
        $token = trim($token);

        $stack = HandlerStack::create($handler);
        $stack->push(self::rejectRedirects(...), 'reject_redirects');

        return new Client([
            'base_uri' => $hostname,
            'handler' => $stack,
            // Guzzle would pass the token header on to a foreign host.
            'allow_redirects' => false,
            'headers' => '' === $token ? [] : [self::TOKEN_HEADER => $token],
        ]);
    }

    /** With redirects switched off Guzzle hands out a 3xx like a success. */
    private static function rejectRedirects(callable $next): \Closure
    {
        return static fn(RequestInterface $request, array $options) => $next($request, $options)->then(
            static function (ResponseInterface $response) use ($request): ResponseInterface {
                if ($response->getStatusCode() >= 300 && $response->getStatusCode() < 400) {
                    throw new BadResponseException(sprintf('%s answered with a redirect (%d), check CRITICALMASS_HOSTNAME.', $request->getUri(), $response->getStatusCode()), $request, $response);
                }

                return $response;
            },
        );
    }
}
