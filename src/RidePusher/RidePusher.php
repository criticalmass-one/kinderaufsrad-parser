<?php declare(strict_types=1);

namespace App\RidePusher;

use App\Model\Ride;
use GuzzleHttp\Client;
use Symfony\Component\Serializer\SerializerInterface;

class RidePusher implements RidePusherInterface
{
    private const string TOKEN_HEADER = 'X-Criticalmass-Token';

    protected Client $client;

    public function __construct(protected SerializerInterface $serializer, string $criticalmassHostname, private readonly string $criticalmassToken = '')
    {
        $this->client = new Client([
            'base_uri' => $criticalmassHostname,
        ]);
    }

    public function postRide(Ride $ride): self
    {
        $citySlug = $ride->getCity()->getMainSlug()->getSlug();

        $apiUrl = sprintf('/api/%s/%s', $citySlug, $ride->getSlug());

        $this->client->post($apiUrl, [
            'headers' => $this->authenticationHeaders(),
            'body' => $this->serializer->serialize($ride, 'json'),
        ]);

        return $this;
    }

    public function putRide(Ride $ride): self
    {
        $citySlug = $ride->getCity()->getMainSlug()->getSlug();

        $apiUrl = sprintf('/api/%s/%s', $citySlug, $ride->getSlug());

        $this->client->put($apiUrl, [
            'headers' => $this->authenticationHeaders(),
            'body' => $this->serializer->serialize($ride, 'json'),
        ]);

        return $this;
    }

    /** @return array<string, string> */
    private function authenticationHeaders(): array
    {
        return '' === $this->criticalmassToken ? [] : [self::TOKEN_HEADER => $this->criticalmassToken];
    }
}
