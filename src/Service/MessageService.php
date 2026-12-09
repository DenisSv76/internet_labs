<?php
namespace App\Service;

use App\DTO\MessageDto;
use App\Entity\Message;
use App\Exception\MessageRejectedException;
use App\Message\Notification;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class MessageService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
        private readonly HuggingFaceModerationService $moderationService,
        private readonly MessageBusInterface $bus,
    ) {}

    /**
     * @throws Exception
     * @throws UnprocessableEntityHttpException
     * @throws MessageRejectedException
     */
    public function sendMessage(MessageDto $messageDto): int
    {
        $errors = $this->validator->validate($messageDto);

        if (count($errors) > 0) {
            $errorsString = (string)$errors;
            throw new UnprocessableEntityHttpException('При отправке сообщения возникли ошибки: ' . $errorsString);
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
}
