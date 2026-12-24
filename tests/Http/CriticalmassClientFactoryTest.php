<?php declare(strict_types=1);

namespace App\Tests\Http;

use App\Tests\Double\GuzzleMockTrait;
use GuzzleHttp\Exception\BadResponseException;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class CriticalmassClientFactoryTest extends TestCase
{
    use GuzzleMockTrait;

    #[Test]
    public function tokenIsTrimmedAndSentWithReadsAndWrites(): void
    {
        $client = $this->createMockedClient([new Response(200), new Response(200), new Response(200)], " test-token\n");

        $client->get('/api/city');
        $client->put('/api/berlin/ride', ['body' => '{}']);
        $client->post('/api/berlin/ride', ['body' => '{}']);

        self::assertCount(3, $this->sentRequests());
        foreach ($this->sentRequests() as $request) {
            self::assertSame(['test-token'], $request->getHeader('X-Criticalmass-Token'));
        }
    }

    /** @return iterable<string, array{string}> */
    public static function emptyTokens(): iterable
    {
        yield 'empty' => [''];
        yield 'blank' => ["  \n"];
    }

    #[Test]
    #[DataProvider('emptyTokens')]
    public function noHeaderIsSentWithoutToken(string $token): void
    {
        $this->createMockedClient([new Response(200)], $token)->get('/api/city');

        self::assertFalse($this->lastRequest()->hasHeader('X-Criticalmass-Token'));
    }

    #[Test]
    public function redirectFailsInsteadOfCarryingTheTokenAway(): void
    {
        $client = $this->createMockedClient([new Response(302, ['Location' => 'https://elsewhere.test/']), new Response(200)], 'test-token');

        try {
            $client->put('/api/berlin/ride');
            self::fail('Expected an exception');
        } catch (BadResponseException $exception) {
            self::assertSame(302, $exception->getResponse()->getStatusCode());
            self::assertStringNotContainsString('test-token', $exception->getMessage());
        }

        self::assertCount(1, $this->sentRequests());
    }
}
