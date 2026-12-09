<?php

namespace App\Tests;

use App\Entity\Message;
use App\Enum\MessageStatus;
use App\Exception\MessageAlreadyProcessedException;
use App\Exception\MessageNotModeratedException;
use PHPUnit\Framework\TestCase;

class MessageTest extends TestCase
{
    public function testNewMessageHasNewStatus(): void
    {
        $message = $this->createMessage();

        $this->assertSame(MessageStatus::New, $message->getStatus());
    }

    public function testApproveChangesStatusToModerated(): void
    {
        $message = $this->createMessage();

        $message->approve();

        $this->assertSame(MessageStatus::Moderated, $message->getStatus());
        $this->assertTrue($message->isModerated());
    }

    public function testRejectChangesStatusToRejected(): void
    {
        $message = $this->createMessage();

        $message->reject();

        $this->assertSame(MessageStatus::Rejected, $message->getStatus());
        $this->assertTrue($message->isRejected());
    }

    public function testMarkAsNotifiedChangesStatusToNotified(): void
    {
        $message = $this->createMessage();
        $message->approve();

        $message->markAsNotified();

        $this->assertSame(MessageStatus::Notified, $message->getStatus());
        $this->assertTrue($message->isNotified());
        $this->assertTrue($message->isNotificationSent());
    }

    public function testMarkAsNotifiedThrowsWhenMessageIsNotModerated(): void
    {
        $message = $this->createMessage();

        $this->expectException(MessageNotModeratedException::class);
        $this->expectExceptionMessage(
            'Нельзя отправить уведомление по сообщению, которое не прошло модерацию.'
        );

        $message->markAsNotified();
    }

    public function testMarkAsNotifiedThrowsWhenMessageIsRejected(): void
    {
        $message = $this->createMessage();
        $message->reject();

        $this->expectException(MessageNotModeratedException::class);
        $this->expectExceptionMessage(
            'Нельзя отправить уведомление по сообщению, которое не прошло модерацию.'
        );

        $message->markAsNotified();
    }

    public function testMarkAsNotifiedThrowsWhenMessageIsAlreadyNotified(): void
    {
        $message = $this->createMessage();
        $message->approve();
        $message->markAsNotified();

        $this->expectException(MessageAlreadyProcessedException::class);
        $this->expectExceptionMessage('Уведомление уже было отправлено.');

        $message->markAsNotified();
    }

    public function testApproveThrowsWhenMessageIsAlreadyModerated(): void
    {
        $message = $this->createMessage();
        $message->approve();

        $this->expectException(MessageAlreadyProcessedException::class);
        $this->expectExceptionMessage('Сообщение уже было обработано.');

        $message->approve();
    }

    public function testRejectThrowsWhenMessageIsAlreadyRejected(): void
    {
        $message = $this->createMessage();
        $message->reject();

        $this->expectException(MessageAlreadyProcessedException::class);
        $this->expectExceptionMessage('Сообщение уже было обработано.');

        $message->reject();
    }

    public function testApproveThrowsAfterNotification(): void
    {
        $message = $this->createMessage();
        $message->approve();
        $message->markAsNotified();

        $this->expectException(MessageAlreadyProcessedException::class);
        $this->expectExceptionMessage('Сообщение уже было обработано.');

        $message->approve();
    }

    public function testRejectThrowsAfterNotification(): void
    {
        $message = $this->createMessage();
        $message->approve();
        $message->markAsNotified();

        $this->expectException(MessageAlreadyProcessedException::class);
        $this->expectExceptionMessage('Сообщение уже было обработано.');

        $message->reject();
    }

    private function createMessage(): Message
    {
        return Message::submit(
            name: 'Иван',
            email: 'ivan@example.com',
            phone: '+79991234567',
            comment: 'Тестовое сообщение',
            ip: '127.0.0.1',
            userAgent: 'PHPUnit',
        );
    }
}
