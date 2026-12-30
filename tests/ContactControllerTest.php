<?php

namespace App\Tests;

use App\Controller\ContactController;
use App\DTO\MessageDto;
use App\Service\MessageService;
use App\Service\RateLimiterService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ContactControllerTest extends TestCase
{
    public function testContactSendsMessageAndReturnsMessageId(): void
    {
        $rateLimiterService = $this->createMock(RateLimiterService::class);
        $messageService = $this->createMock(MessageService::class);

        $rateLimiterService
            ->expects($this->once())
            ->method('consumeOrThrow')
            ->with('192.168.1.100');

        $messageService
            ->expects($this->once())
            ->method('sendMessage')
            ->with($this->callback(
                function (MessageDto $messageDto): bool {
                    return $messageDto->name === 'Иван'
                        && $messageDto->email === 'ivan@example.com'
                        && $messageDto->phone === '+79991234567'
                        && $messageDto->comment === 'Тестовое сообщение'
                        && $messageDto->ip === '192.168.1.100'
                        && $messageDto->agent === 'Test Browser/1.0';
                }
            ))
            ->willReturn(123);

        $controller = $this->createController(
            $rateLimiterService,
            $messageService,
        );

        $request = $this->createJsonRequest(
            [
                'name' => 'Иван',
                'email' => 'ivan@example.com',
                'phone' => '+79991234567',
                'comment' => 'Тестовое сообщение',
            ],
            '192.168.1.100',
            'Test Browser/1.0',
        );

        $response = $controller->contact($request);

        $this->assertSame(Response::HTTP_OK, $response->getStatusCode());
        $this->assertSame(
            ['message_id' => 123],
            json_decode($response->getContent(), true)
        );
    }

    public function testContactPassesClientIpToRateLimiter(): void
    {
        $rateLimiterService = $this->createMock(RateLimiterService::class);
        $messageService = $this->createStub(MessageService::class);

        $rateLimiterService
            ->expects($this->once())
            ->method('consumeOrThrow')
            ->with('10.20.30.40');

        $messageService
            ->method('sendMessage')
            ->willReturn(1);

        $controller = $this->createController(
            $rateLimiterService,
            $messageService,
        );

        $request = $this->createJsonRequest(
            [
                'name' => 'Иван',
                'email' => 'ivan@example.com',
                'phone' => '+79991234567',
                'comment' => 'Тест',
            ],
            '10.20.30.40',
        );

        $controller->contact($request);
    }

    public function testContactStoresUserAgentInDto(): void
    {
        $rateLimiterService = $this->createStub(RateLimiterService::class);

        $rateLimiterService
            ->method('consumeOrThrow');

        $messageService = $this->createMock(MessageService::class);

        $messageService
            ->expects($this->once())
            ->method('sendMessage')
            ->with($this->callback(
                function (MessageDto $messageDto): bool {
                    return $messageDto->agent === 'Mozilla/5.0 Test';
                }
            ))
            ->willReturn(456);

        $controller = $this->createController(
            $rateLimiterService,
            $messageService,
        );

        $request = $this->createJsonRequest(
            [
                'name' => 'Петр',
                'email' => 'petr@example.com',
                'phone' => '+79990001122',
                'comment' => 'Сообщение',
            ],
            '127.0.0.1',
            'Mozilla/5.0 Test',
        );

        $controller->contact($request);
    }

    public function testContactDoesNotSendMessageWhenRateLimitThrowsException(): void
    {
        $rateLimiterService = $this->createMock(RateLimiterService::class);
        $messageService = $this->createMock(MessageService::class);

        $rateLimiterService
            ->expects($this->once())
            ->method('consumeOrThrow')
            ->with('192.168.1.50')
            ->willThrowException(
                new \RuntimeException('Too many requests')
            );

        $messageService
            ->expects($this->never())
            ->method('sendMessage');

        $controller = $this->createController(
            $rateLimiterService,
            $messageService,
        );

        $request = $this->createJsonRequest(
            [
                'name' => 'Иван',
                'email' => 'ivan@example.com',
                'phone' => '+79991234567',
                'comment' => 'Тест',
            ],
            '192.168.1.50',
        );

        $this->expectException(\RuntimeException::class);

        $controller->contact($request);
    }

    public function testContactReturnsMessageIdFromMessageService(): void
    {
        $rateLimiterService = $this->createStub(RateLimiterService::class);

        $rateLimiterService
            ->method('consumeOrThrow');

        $messageService = $this->createMock(MessageService::class);

        $messageService
            ->expects($this->once())
            ->method('sendMessage')
            ->willReturn(98765);

        $controller = $this->createController(
            $rateLimiterService,
            $messageService,
        );

        $request = $this->createJsonRequest(
            [
                'name' => 'Анна',
                'email' => 'anna@example.com',
                'phone' => '+79995556677',
                'comment' => 'Проверка ID',
            ],
            '172.16.0.10',
        );

        $response = $controller->contact($request);

        $this->assertSame(
            ['message_id' => 98765],
            json_decode($response->getContent(), true)
        );
    }

    public function testContactRejectsTooLongUserAgentAfterFillingDto(): void
    {
        $rateLimiterService = $this->createMock(RateLimiterService::class);
        $rateLimiterService
            ->expects($this->never())
            ->method('consumeOrThrow');

        $messageService = $this->createMock(MessageService::class);
        $messageService
            ->expects($this->never())
            ->method('sendMessage');

        $controller = new ContactController(
            $rateLimiterService,
            $messageService,
            Validation::createValidatorBuilder()
                ->enableAttributeMapping()
                ->getValidator(),
        );

        $request = $this->createJsonRequest(
            [
                'name' => 'Иван',
                'email' => 'ivan@example.com',
                'phone' => '+79991234567',
                'comment' => 'Тест',
            ],
            '192.168.1.100',
            str_repeat('A', 501),
        );

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage(
            'User-Agent должен содержать максимум 500 символов'
        );

        $controller->contact($request);
    }

    public function testContactRejectsMissingUserAgentAfterFillingDto(): void
    {
        $rateLimiterService = $this->createMock(RateLimiterService::class);
        $rateLimiterService
            ->expects($this->never())
            ->method('consumeOrThrow');

        $messageService = $this->createMock(MessageService::class);
        $messageService
            ->expects($this->never())
            ->method('sendMessage');

        $controller = new ContactController(
            $rateLimiterService,
            $messageService,
            Validation::createValidatorBuilder()
                ->enableAttributeMapping()
                ->getValidator(),
        );

        $request = $this->createJsonRequest(
            [
                'name' => 'Иван',
                'email' => 'ivan@example.com',
                'phone' => '+79991234567',
                'comment' => 'Тест',
            ],
            '192.168.1.100',
            null,
        );

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('User-Agent не может быть пустым');

        $controller->contact($request);
    }

    public function testContactRejectsInvalidJson(): void
    {
        $rateLimiterService = $this->createMock(RateLimiterService::class);
        $rateLimiterService
            ->expects($this->never())
            ->method('consumeOrThrow');

        $messageService = $this->createMock(MessageService::class);
        $messageService
            ->expects($this->never())
            ->method('sendMessage');

        $controller = $this->createController(
            $rateLimiterService,
            $messageService,
        );

        $request = Request::create(
            '/api/contact',
            'POST',
            [],
            [],
            [],
            [
                'REMOTE_ADDR' => '192.168.1.100',
                'CONTENT_TYPE' => 'application/json',
            ],
            '{invalid json',
        );

        $this->expectException(BadRequestHttpException::class);
        $this->expectExceptionMessage('Некорректный JSON в теле запроса.');

        $controller->contact($request);
    }

    private function createController(
        RateLimiterService $rateLimiterService,
        MessageService $messageService,
    ): ContactController {
        $validator = $this->createStub(ValidatorInterface::class);
        $validator
            ->method('validate')
            ->willReturn(new ConstraintViolationList());

        return new ContactController(
            $rateLimiterService,
            $messageService,
            $validator,
        );
    }

    private function createJsonRequest(
        array $payload,
        string $ip,
        ?string $userAgent = 'PHPUnit',
    ): Request {
        $request = Request::create(
            '/api/contact',
            'POST',
            [],
            [],
            [],
            [
                'REMOTE_ADDR' => $ip,
                'CONTENT_TYPE' => 'application/json',
            ],
            json_encode($payload, JSON_THROW_ON_ERROR),
        );

        if (null === $userAgent) {
            $request->headers->remove('User-Agent');
        } else {
            $request->headers->set('User-Agent', $userAgent);
        }

        return $request;
    }
}
