<?php

namespace App\Entity;

use App\Enum\MessageStatus;
use App\Exception\MessageAlreadyProcessedException;
use App\Exception\MessageNotModeratedException;
use App\Repository\MessageRepository;
use Doctrine\ORM\Mapping as ORM;
use \DateTimeImmutable;

#[ORM\Entity(repositoryClass: MessageRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Message
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private int $id = 0;

    #[ORM\Column(length: 40)]
    private ?string $name = null;

    #[ORM\Column(length: 100)]
    private ?string $email = null;

    #[ORM\Column(length: 20)]
    private ?string $phone = null;

    #[ORM\Column(length: 45)]
    private ?string $ip = null;

    #[ORM\Column(length: 500)]
    private ?string $userAgent = null;

    #[ORM\Column(length: 255)]
    private ?string $comment = null;

    #[ORM\Column(type: 'string', length: 20, enumType: MessageStatus::class)]
    private MessageStatus $status = MessageStatus::New;

    #[ORM\Column]
    private ?DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?DateTimeImmutable $updatedAt = null;

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getIp(): ?string
    {
        return $this->ip;
    }

    public function setIp(?string $ip): static
    {
        $this->ip = $ip;

        return $this;
    }

    public function getUserAgent(): ?string
    {
        return $this->userAgent;
    }

    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }

    public function getStatus(): MessageStatus
    {
        return $this->status;
    }

    public function isNotificationSent(): bool
    {
        return $this->isNotified();
    }

    public function approve(): void
    {
        if (MessageStatus::New !== $this->status) {
            throw new MessageAlreadyProcessedException(
                'Сообщение уже было обработано.'
            );
        }

        $this->status = MessageStatus::Moderated;
    }

    public function reject(): void
    {
        if (MessageStatus::New !== $this->status) {
            throw new MessageAlreadyProcessedException(
                'Сообщение уже было обработано.'
            );
        }

        $this->status = MessageStatus::Rejected;
    }

    public function markAsNotified(): void
    {
        if (MessageStatus::Notified === $this->status) {
            throw new MessageAlreadyProcessedException(
                'Уведомление уже было отправлено.'
            );
        }

        if (MessageStatus::Moderated !== $this->status) {
            throw new MessageNotModeratedException(
                'Нельзя отправить уведомление по сообщению, которое не прошло модерацию.'
            );
        }

        $this->status = MessageStatus::Notified;
    }

    public function isModerated(): bool
    {
        return MessageStatus::Moderated === $this->status;
    }

    public function isNotified(): bool
    {
        return MessageStatus::Notified === $this->status;
    }

    public function isRejected(): bool
    {
        return MessageStatus::Rejected === $this->status;
    }

    public static function submit(
        string $name,
        string $email,
        string $phone,
        string $comment,
        ?string $ip,
        ?string $userAgent,
    ): self {
        $message = new self();
        $message->name = $name;
        $message->email = $email;
        $message->phone = $phone;
        $message->comment = $comment;
        $message->ip = $ip;
        $message->userAgent = $userAgent;
        $message->status = MessageStatus::New;

        return $message;
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    #[ORM\PrePersist]
    public function setCreatedAt(): static
    {
        $this->createdAt = new DateTimeImmutable();
        $this->updatedAt = new DateTimeImmutable();

        return $this;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    #[ORM\PreUpdate]
    public function setUpdatedAt(): static
    {
        $this->updatedAt = new DateTimeImmutable();

        return $this;
    }
}
