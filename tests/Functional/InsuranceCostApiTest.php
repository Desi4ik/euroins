<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Tests\Double\CbrExchangeFixture;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class InsuranceCostApiTest extends WebTestCase
{
    protected function setUp(): void
    {
        CbrExchangeFixture::$calls = 0;
        CbrExchangeFixture::$status = 200;
        CbrExchangeFixture::$body = null;

        $database = dirname(__DIR__, 2).'/var/test.db';
        if (is_file($database)) {
            unlink($database);
        }

        parent::setUp();
        self::bootKernel();
        $container = static::getContainer();
        $container->get('cache.app')->clear();
        if ($container->has('cache.rate_limiter')) {
            $container->get('cache.rate_limiter')->clear();
        }
        $entityManager = $container->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $schema = new SchemaTool($entityManager);
        $schema->createSchema($entityManager->getMetadataFactory()->getAllMetadata());
        self::ensureKernelShutdown();
    }

    public function testSpecificationExample(): void
    {
        $client = static::createClient();
        $key = $this->issueKey($client);

        $this->calculate($client, $key, [
            'insuredSum' => 30000,
            'startDate' => '2025-10-01',
            'endDate' => '2025-10-03',
            'currency' => 'EUR',
        ]);

        $content = (string) $client->getResponse()->getContent();
        self::assertSame(200, $client->getResponse()->getStatusCode(), $content);
        self::assertSame(
            '{"costInCurrency":1.80,"costInRub":144.00,"days":3,"dailyCoefficient":0.6,"exchangeRate":80.0000,"insuredSum":30000}',
            $content,
        );

        $this->calculate($client, $key, [
            'insuredSum' => 30000,
            'startDate' => '2025-10-01',
            'endDate' => '2025-10-03',
            'currency' => 'eur',
        ]);
        self::assertSame(200, $client->getResponse()->getStatusCode());
        self::assertSame(1, CbrExchangeFixture::$calls);
    }

    public function testOneDayTrip(): void
    {
        $client = static::createClient();
        $key = $this->issueKey($client);

        $this->calculate($client, $key, [
            'insuredSum' => 50000,
            'startDate' => '2025-10-01',
            'endDate' => '2025-10-01',
            'currency' => 'USD',
        ]);

        self::assertSame(
            '{"costInCurrency":0.80,"costInRub":72.00,"days":1,"dailyCoefficient":0.8,"exchangeRate":90.0000,"insuredSum":50000}',
            (string) $client->getResponse()->getContent(),
        );
    }

    public function testRejectsGarbageBeforeCallingTheRateProvider(): void
    {
        $client = static::createClient();
        $key = $this->issueKey($client);

        $this->calculate($client, $key, [
            'insuredSum' => 10000,
            'startDate' => '2025-10-03',
            'endDate' => '2025-10-01',
            'currency' => 'GBP',
        ]);

        self::assertSame(422, $client->getResponse()->getStatusCode());
        self::assertSame('invalid_trip', json_decode((string) $client->getResponse()->getContent(), true)['error']);
        self::assertSame(0, CbrExchangeFixture::$calls);

        $this->calculate($client, $key, [
            'insuredSum' => 10000,
            'startDate' => '2025-10-01',
            'endDate' => '2025-10-03',
            'currency' => 'EUR',
        ]);
        $payload = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame(422, $client->getResponse()->getStatusCode());
        self::assertSame('unsupported_insured_sum', $payload['error']);
        self::assertSame(0, CbrExchangeFixture::$calls);

        $client->request(
            'POST',
            '/api/v1/insurance/cost',
            server: $this->apiHeaders($key),
            content: '{"insuredSum":30000,"startDate":"2025-10-01","endDate":"2025-10-03","currency":"EUR","extra":1}',
        );
        self::assertSame(422, $client->getResponse()->getStatusCode());
        self::assertSame(0, CbrExchangeFixture::$calls);

        $client->request(
            'POST',
            '/api/v1/insurance/cost',
            server: $this->apiHeaders($key),
            content: '{"insuredSum":"30000","startDate":"2025-10-01","endDate":"2025-10-03","currency":"EUR"}',
        );
        self::assertSame(422, $client->getResponse()->getStatusCode());
        self::assertSame(0, CbrExchangeFixture::$calls);

        $client->request('POST', '/api/v1/insurance/cost', server: $this->apiHeaders($key), content: '{');
        self::assertSame(400, $client->getResponse()->getStatusCode());
        self::assertSame(0, CbrExchangeFixture::$calls);
    }

    public function testRequiresAnApiKeyAndHidesIssuanceBehindTheAdminToken(): void
    {
        $client = static::createClient();

        $client->request('POST', '/api/v1/access-keys', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], content: '{"name":"partner"}');
        self::assertSame(401, $client->getResponse()->getStatusCode());

        $client->request('POST', '/api/v1/insurance/cost', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], content: '{}');
        self::assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testRevokedKeyIsRejected(): void
    {
        $client = static::createClient();
        $client->request('POST', '/api/v1/access-keys', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_ADMIN_TOKEN' => 'test-admin-token',
        ], content: '{"name":"partner"}');
        /** @var array{id: string, key: string} $issued */
        $issued = json_decode((string) $client->getResponse()->getContent(), true);

        $client->request('DELETE', '/api/v1/access-keys/'.$issued['id'], server: [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_ADMIN_TOKEN' => 'test-admin-token',
        ]);
        self::assertSame(204, $client->getResponse()->getStatusCode());

        $this->calculate($client, $issued['key'], [
            'insuredSum' => 30000,
            'startDate' => '2025-10-01',
            'endDate' => '2025-10-03',
            'currency' => 'EUR',
        ]);
        self::assertSame(401, $client->getResponse()->getStatusCode());
    }

    public function testRateLimit(): void
    {
        $client = static::createClient();
        $key = $this->issueKey($client);
        $body = [
            'insuredSum' => 30000,
            'startDate' => '2025-10-01',
            'endDate' => '2025-10-01',
            'currency' => 'EUR',
        ];

        for ($i = 0; $i < 5; ++$i) {
            $this->calculate($client, $key, $body);
            self::assertSame(200, $client->getResponse()->getStatusCode());
        }

        $this->calculate($client, $key, $body);
        self::assertSame(429, $client->getResponse()->getStatusCode());
        self::assertSame('rate_limited', json_decode((string) $client->getResponse()->getContent(), true)['error']);
    }

    public function testUpstreamFailureIsAServerError(): void
    {
        $client = static::createClient();
        $key = $this->issueKey($client);
        CbrExchangeFixture::$status = 503;

        $this->calculate($client, $key, [
            'insuredSum' => 30000,
            'startDate' => '2025-10-01',
            'endDate' => '2025-10-03',
            'currency' => 'EUR',
        ]);

        $payload = json_decode((string) $client->getResponse()->getContent(), true);
        self::assertSame(502, $client->getResponse()->getStatusCode());
        self::assertSame('exchange_rate_unavailable', $payload['error']);
    }

    private function issueKey(KernelBrowser $client): string
    {
        $client->request('POST', '/api/v1/access-keys', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_ADMIN_TOKEN' => 'test-admin-token',
        ], content: '{"name":"partner"}');

        self::assertSame(201, $client->getResponse()->getStatusCode(), (string) $client->getResponse()->getContent());
        /** @var array{key: string} $payload */
        $payload = json_decode((string) $client->getResponse()->getContent(), true);

        return $payload['key'];
    }

    /**
     * @param array<string, mixed> $body
     */
    private function calculate(KernelBrowser $client, string $key, array $body): void
    {
        $client->request(
            'POST',
            '/api/v1/insurance/cost',
            server: $this->apiHeaders($key),
            content: json_encode($body, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, string>
     */
    private function apiHeaders(string $key): array
    {
        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_API_KEY' => $key,
        ];
    }
}
