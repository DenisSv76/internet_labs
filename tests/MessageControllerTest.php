<?php

namespace App\Tests;

use App\Controller\MessageController;
use App\Service\MessageQueryService;
use App\Service\MessageService;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class MessageControllerTest extends TestCase
{
    public function testFindByEmailReturnsMatchingMessages(): void
    {
        $messages = [
            ['id' => 1, 'email' => 'ivan@example.com'],
        ];

        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByEmail')
            ->with('ivan@example.com')
            ->willReturn($messages);

        $request = Request::create('/api/messages/by-email', 'GET', [
            'email' => 'ivan@example.com',
        ]);

        $response = $this->createController($messageQueryService)->findByEmail($request);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame('application/json', $response->headers->get('Content-Type'));
        $this->assertSame($messages, json_decode((string) $response->getContent(), true));
    }

    public function testFindByEmailDoesNotCatchServiceException(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByEmail')
            ->willThrowException(new UnprocessableEntityHttpException('Некорректный формат email.'));

        $request = Request::create('/api/messages/by-email', 'GET', [
            'email' => 'not-an-email',
        ]);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Некорректный формат email.');

        $this->createController($messageQueryService)->findByEmail($request);
    }

    public function testFindByEmailPassesNullWhenParameterMissing(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByEmail')
            ->with(null)
            ->willThrowException(new UnprocessableEntityHttpException('Некорректный формат email.'));

        $request = Request::create('/api/messages/by-email', 'GET');

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Некорректный формат email.');

        $this->createController($messageQueryService)->findByEmail($request);
    }

    public function testFindByIpReturnsMatchingMessages(): void
    {
        $messages = [
            ['id' => 1, 'ip' => '192.168.1.100'],
        ];

        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByIp')
            ->with('192.168.1.100')
            ->willReturn($messages);

        $request = Request::create('/api/messages/by-ip', 'GET', [
            'ip' => '192.168.1.100',
        ]);

        $response = $this->createController($messageQueryService)->findByIp($request);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame($messages, json_decode((string) $response->getContent(), true));
    }

    public function testFindByIpDoesNotCatchServiceException(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByIp')
            ->willThrowException(new UnprocessableEntityHttpException('Некорректный формат IP-адреса.'));

        $request = Request::create('/api/messages/by-ip', 'GET', [
            'ip' => 'not-an-ip',
        ]);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Некорректный формат IP-адреса.');

        $this->createController($messageQueryService)->findByIp($request);
    }

    public function testFindByIpPassesNullWhenParameterMissing(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByIp')
            ->with(null)
            ->willThrowException(new UnprocessableEntityHttpException('Некорректный формат IP-адреса.'));

        $request = Request::create('/api/messages/by-ip', 'GET');

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Некорректный формат IP-адреса.');

        $this->createController($messageQueryService)->findByIp($request);
    }

    public function testFindLatestUsesDefaultLimit(): void
    {
        $messages = [
            ['id' => 2],
        ];

        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findLatest')
            ->with(50)
            ->willReturn($messages);

        $request = Request::create('/api/messages/latest', 'GET');

        $response = $this->createController($messageQueryService)->findLatest($request);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame($messages, json_decode((string) $response->getContent(), true));
    }

    public function testFindLatestCastsLimitToInteger(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findLatest')
            ->with(10)
            ->willReturn([]);

        $request = Request::create('/api/messages/latest', 'GET', [
            'limit' => '10',
        ]);

        $response = $this->createController($messageQueryService)->findLatest($request);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame([], json_decode((string) $response->getContent(), true));
    }

    public function testFindLatestDoesNotCatchServiceException(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findLatest')
            ->with(0)
            ->willThrowException(new UnprocessableEntityHttpException('Параметр limit должен быть от 1 до 100.'));

        $request = Request::create('/api/messages/latest', 'GET', [
            'limit' => '0',
        ]);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Параметр limit должен быть от 1 до 100.');

        $this->createController($messageQueryService)->findLatest($request);
    }

    public function testCountByCreatedAtBetweenReturnsCount(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('countByCreatedAtBetween')
            ->with(
                '2026-01-01T00:00:00+00:00',
                '2026-12-31T23:59:59+00:00',
            )
            ->willReturn(7);

        $request = Request::create('/api/messages/count', 'GET', [
            'from' => '2026-01-01T00:00:00+00:00',
            'to' => '2026-12-31T23:59:59+00:00',
        ]);

        $response = $this->createController($messageQueryService)->countByCreatedAtBetween($request);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(['count' => 7], json_decode((string) $response->getContent(), true));
    }

    public function testCountByCreatedAtBetweenPassesEmptyStringsWhenParametersMissing(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('countByCreatedAtBetween')
            ->with('', '')
            ->willReturn(0);

        $request = Request::create('/api/messages/count', 'GET');

        $response = $this->createController($messageQueryService)->countByCreatedAtBetween($request);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(['count' => 0], json_decode((string) $response->getContent(), true));
    }

    public function testCountByCreatedAtBetweenDoesNotCatchServiceException(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('countByCreatedAtBetween')
            ->willThrowException(new UnprocessableEntityHttpException('Параметр from не может быть больше параметра to.'));

        $request = Request::create('/api/messages/count', 'GET', [
            'from' => '2026-12-31T00:00:00+00:00',
            'to' => '2026-01-01T00:00:00+00:00',
        ]);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Параметр from не может быть больше параметра to.');

        $this->createController($messageQueryService)->countByCreatedAtBetween($request);
    }

    public function testFindByCommentReturnsMatchingMessages(): void
    {
        $messages = [
            ['id' => 3, 'comment' => 'Доставка завтра'],
        ];

        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByComment')
            ->with('Доставка')
            ->willReturn($messages);

        $request = Request::create('/api/messages/by-comment', 'GET', [
            'comment' => 'Доставка',
        ]);

        $response = $this->createController($messageQueryService)->findByComment($request);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame($messages, json_decode((string) $response->getContent(), true));
    }

    public function testFindByCommentDoesNotCatchServiceException(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByComment')
            ->willThrowException(new UnprocessableEntityHttpException('Параметр comment обязателен.'));

        $request = Request::create('/api/messages/by-comment', 'GET', [
            'comment' => '   ',
        ]);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Параметр comment обязателен.');

        $this->createController($messageQueryService)->findByComment($request);
    }

    public function testFindByCommentPassesNullWhenParameterMissing(): void
    {
        $messageQueryService = $this->createMock(MessageQueryService::class);
        $messageQueryService
            ->expects($this->once())
            ->method('findByComment')
            ->with(null)
            ->willThrowException(new UnprocessableEntityHttpException('Параметр comment обязателен.'));

        $request = Request::create('/api/messages/by-comment', 'GET');

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Параметр comment обязателен.');

        $this->createController($messageQueryService)->findByComment($request);
    }

    public function testDeleteReturnsNoContentAndCallsService(): void
    {
        $messageQueryService = $this->createStub(MessageQueryService::class);
        $messageService = $this->createMock(MessageService::class);
        $messageService
            ->expects($this->once())
            ->method('deleteMessage')
            ->with(42);

        $response = $this->createController($messageQueryService, $messageService)->delete(42);

        $this->assertSame(Response::HTTP_NO_CONTENT, $response->getStatusCode());
        $this->assertSame('', (string) $response->getContent());
    }

    public function testDeleteDoesNotCatchServiceException(): void
    {
        $messageQueryService = $this->createStub(MessageQueryService::class);
        $messageService = $this->createMock(MessageService::class);
        $messageService
            ->expects($this->once())
            ->method('deleteMessage')
            ->with(404)
            ->willThrowException(new NotFoundHttpException('Сообщение не найдено.'));

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Сообщение не найдено.');

        $this->createController($messageQueryService, $messageService)->delete(404);
    }

    private function createController(
        MessageQueryService $messageQueryService,
        ?MessageService $messageService = null,
    ): MessageController {
        $controller = new MessageController(
            $messageQueryService,
            $messageService ?? $this->createStub(MessageService::class),
        );

        $container = $this->createStub(ContainerInterface::class);
        $container
            ->method('has')
            ->willReturn(false);

        $controller->setContainer($container);

        return $controller;
    }
}
