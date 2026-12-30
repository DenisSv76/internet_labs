<?php
namespace App\Service;

use App\DTO\MessageDto;
use App\Entity\Message;
use App\Exception\MessageRejectedException;
use App\Message\Notification;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\MessageBusInterface;

class MessageService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ModerationServiceInterface $moderationService,
        private readonly MessageBusInterface $bus,
    ) {}

    /**
     * @throws Exception
     * @throws MessageRejectedException
     */
    public function sendMessage(MessageDto $messageDto): int
    {
        if (null === $messageDto->ip || null === $messageDto->agent) {
            throw new \InvalidArgumentException('IP и User-Agent обязательны.');
        }

        $message = Message::submit(
            name: $messageDto->name,
            email: $messageDto->email,
            phone: $messageDto->phone,
            comment: $messageDto->comment,
            ip: $messageDto->ip,
            userAgent: $messageDto->agent,
        );

        $moderation = $this->moderationService->moderateMessage($messageDto->comment);

        if ($moderation->isAllowed) {
            $message->approve();
        } else {
            $message->reject();
        }

        if ($message->isRejected()) {
            throw new MessageRejectedException(
                "Ваше сообщение неприемлемо по следующей причине: {$moderation->explanation}"
            );
        }

        $this->entityManager->persist($message);
        $this->entityManager->flush();

        $notification = new Notification(
            contactMessageId: $message->getId(),
        );
        $this->bus->dispatch($notification);

        return $message->getId();
    }

    /**
     * @throws NotFoundHttpException
     */
    public function deleteMessage(int $id): void
    {
        $message = $this->entityManager->find(Message::class, $id);

        if (null === $message) {
            throw new NotFoundHttpException('Сообщение не найдено.');
        }

        $this->entityManager->remove($message);
        $this->entityManager->flush();
    }
}
