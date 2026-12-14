<?php

namespace App\Tests;

use App\DTO\MessageDto;
use App\DTO\ModerateMessageDto;
use App\Entity\Message;
use App\Enum\MessageStatus;
use App\Exception\MessageRejectedException;
use App\Message\Notification;
use App\Service\HuggingFaceModerationService;
use App\Service\MessageService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class MessageServiceTest extends TestCase
{
    public function testSendMessagePersistsAndDispatches(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $moderationService = $this->createMock(HuggingFaceModerationService::class);
        $bus = $this->createMock(MessageBusInterface::class);

        $messageDto = new MessageDto(
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+123456789',
            comment: 'Hello, this is a valid message.',
            ip: '127.0.0.1',
            agent: 'PHPUnit',
        );

        $moderationService
            ->expects($this->once())
            ->method('moderateMessage')
            ->with($messageDto->comment)
            ->willReturn(new ModerateMessageDto(
                isAllowed: true,
                explanation: 'Message is allowed.',
            ));

        $message = null;

        $entityManager
            ->expects($this->once())
            ->method('persist')
            ->with($this->callback(
                function (Message $persistedMessage) use (&$message): bool {
                    $message = $persistedMessage;

                    return $persistedMessage->getName() === 'John Doe'
                        && $persistedMessage->getEmail() === 'john@example.com'
                        && $persistedMessage->getPhone() === '+123456789'
                        && $persistedMessage->getComment() === 'Hello, this is a valid message.'
                        && $persistedMessage->getIp() === '127.0.0.1'
                        && $persistedMessage->getUserAgent() === 'PHPUnit';
                }
            ));

        $entityManager
            ->expects($this->once())
            ->method('flush')
            ->willReturnCallback(
                function () use (&$message): void {
                    $reflection = new \ReflectionProperty(Message::class, 'id');
                    $reflection->setValue($message, 123);
                }
            );

        $bus
            ->expects($this->once())
            ->method('dispatch')
            ->with($this->callback(
                function (Notification $notification): bool {
                    return $notification->contactMessageId === 123;
                }
            ))
            ->willReturn(new Envelope(new Notification(123)));

        $service = new MessageService(
            entityManager: $entityManager,
            moderationService: $moderationService,
            bus: $bus,
        );

        $result = $service->sendMessage($messageDto);

        $this->assertSame(123, $result);
        $this->assertSame(MessageStatus::Moderated, $message->getStatus());
    }

    public function testSendMessageRejectsMessageWithoutPersisting(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $moderationService = $this->createMock(HuggingFaceModerationService::class);
        $bus = $this->createMock(MessageBusInterface::class);

        $messageDto = new MessageDto(
            name: 'John Doe',
            email: 'john@example.com',
            phone: '+123456789',
            comment: 'Bad message',
            ip: '127.0.0.1',
            agent: 'PHPUnit',
        );

        $moderationService
            ->expects($this->once())
            ->method('moderateMessage')
            ->with($messageDto->comment)
            ->willReturn(new ModerateMessageDto(
                isAllowed: false,
                explanation: 'Spam',
            ));

        $entityManager
            ->expects($this->never())
            ->method('persist');

        $entityManager
            ->expects($this->never())
            ->method('flush');

        $bus
            ->expects($this->never())
            ->method('dispatch');

        $service = new MessageService(
            entityManager: $entityManager,
            moderationService: $moderationService,
            bus: $bus,
        );

        $this->expectException(MessageRejectedException::class);
        $this->expectExceptionMessage(
            'Ваше сообщение неприемлемо по следующей причине: Spam'
        );

        $service->sendMessage($messageDto);
    }

    public function testDeleteMessageRemovesAndFlushes(): void
    {
        $message = $this->createStub(Message::class);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager
            ->expects($this->once())
            ->method('find')
            ->with(Message::class, 42)
            ->willReturn($message);
        $entityManager
            ->expects($this->once())
            ->method('remove')
            ->with($message);
        $entityManager
            ->expects($this->once())
            ->method('flush');

        $service = new MessageService(
            entityManager: $entityManager,
            moderationService: $this->createStub(HuggingFaceModerationService::class),
            bus: $this->createStub(MessageBusInterface::class),
        );

        $service->deleteMessage(42);
    }

    public function testDeleteMessageThrowsNotFoundWhenMessageDoesNotExist(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager
            ->expects($this->once())
            ->method('find')
            ->with(Message::class, 999)
            ->willReturn(null);
        $entityManager
            ->expects($this->never())
            ->method('remove');
        $entityManager
            ->expects($this->never())
            ->method('flush');

        $service = new MessageService(
            entityManager: $entityManager,
            moderationService: $this->createStub(HuggingFaceModerationService::class),
            bus: $this->createStub(MessageBusInterface::class),
        );

        $this->expectException(NotFoundHttpException::class);
        $this->expectExceptionMessage('Сообщение не найдено.');

        $service->deleteMessage(999);
    }
}
