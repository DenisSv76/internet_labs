<?php

namespace App\Tests;

use App\Service\MessageQueryService;
use App\Service\MessageService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MessageApiSecurityTest extends WebTestCase
{
    private const TEST_KEY = 'test-admin-key';

    public function testProtectedEndpointReturnsJson401WithoutKey(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/messages/latest');

        $response = $client->getResponse();

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('Bearer', $response->headers->get('WWW-Authenticate'));
        self::assertJsonStringEqualsJsonString(
            '{"error":"Unauthorized"}',
            (string) $response->getContent(),
        );
    }

    public function testProtectedEndpointReturnsJson401WithWrongKey(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/messages/latest', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer wrong-key',
        ]);

        $response = $client->getResponse();

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertSame('Bearer', $response->headers->get('WWW-Authenticate'));
        self::assertJsonStringEqualsJsonString(
            '{"error":"Unauthorized"}',
            (string) $response->getContent(),
        );
    }

    public function testProtectedEndpointReturns200WithValidKey(): void
    {
        $client = static::createClient();

        $queryService = $this->createMock(MessageQueryService::class);
        $queryService
            ->expects($this->once())
            ->method('findLatest')
            ->with(50)
            ->willReturn([]);

        static::getContainer()->set(MessageQueryService::class, $queryService);

        $client->request('GET', '/api/messages/latest', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.self::TEST_KEY,
        ]);

        $response = $client->getResponse();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([], json_decode((string) $response->getContent(), true));
    }

    public function testDeleteEndpointReturns401WithoutKey(): void
    {
        $client = static::createClient();
        $client->request('DELETE', '/api/messages/1');

        self::assertSame(Response::HTTP_UNAUTHORIZED, $client->getResponse()->getStatusCode());
    }

    public function testDeleteEndpointReturns204WithValidKey(): void
    {
        $client = static::createClient();

        $messageService = $this->createMock(MessageService::class);
        $messageService
            ->expects($this->once())
            ->method('deleteMessage')
            ->with(42);

        static::getContainer()->set(MessageService::class, $messageService);

        $client->request('DELETE', '/api/messages/42', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.self::TEST_KEY,
        ]);

        self::assertSame(Response::HTTP_NO_CONTENT, $client->getResponse()->getStatusCode());
    }

    public function testDeleteEndpointReturns404WhenMessageDoesNotExist(): void
    {
        $client = static::createClient();

        $messageService = $this->createStub(MessageService::class);
        $messageService
            ->method('deleteMessage')
            ->willThrowException(new NotFoundHttpException('Сообщение не найдено.'));

        static::getContainer()->set(MessageService::class, $messageService);

        $client->request('DELETE', '/api/messages/999', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.self::TEST_KEY,
        ]);

        $response = $client->getResponse();

        self::assertSame(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        self::assertJsonStringEqualsJsonString(
            '{"error":"Сообщение не найдено."}',
            (string) $response->getContent(),
        );
    }

    public function testQueryParameterTokenIsNotAccepted(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/messages/latest?access_token='.self::TEST_KEY);

        $response = $client->getResponse();

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testByEmailEndpointReturns200WithValidKey(): void
    {
        $client = static::createClient();

        $queryService = $this->createMock(MessageQueryService::class);
        $queryService
            ->expects($this->once())
            ->method('findByEmail')
            ->with('ivan@example.com')
            ->willReturn([]);

        static::getContainer()->set(MessageQueryService::class, $queryService);

        $client->request('GET', '/api/messages/by-email?email=ivan%40example.com', [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.self::TEST_KEY,
        ]);

        $response = $client->getResponse();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame([], json_decode((string) $response->getContent(), true));
    }

    public function testPublicContactEndpointDoesNotRequireKey(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/api/contact',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{}',
        );

        $response = $client->getResponse();

        self::assertSame(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        self::assertNotSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    public function testCorsPreflightIsNotBlockedBySecurity(): void
    {
        $client = static::createClient();
        $client->request('OPTIONS', '/api/messages/latest', [], [], [
            'HTTP_ORIGIN' => 'https://example.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
        ]);

        $response = $client->getResponse();

        self::assertNotSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
        self::assertNotSame(Response::HTTP_FORBIDDEN, $response->getStatusCode());
        self::assertNotNull($response->headers->get('Access-Control-Allow-Origin'));
        self::assertStringContainsString(
            'authorization',
            strtolower((string) $response->headers->get('Access-Control-Allow-Headers')),
        );
    }

    public function testOpenApiDocumentIsPublic(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/doc.json');

        $response = $client->getResponse();

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());

        $document = json_decode((string) $response->getContent(), true);

        self::assertIsArray($document);
        self::assertSame(
            ['type' => 'http', 'scheme' => 'bearer'],
            $document['components']['securitySchemes']['bearerAuth'] ?? null,
        );
    }
}
