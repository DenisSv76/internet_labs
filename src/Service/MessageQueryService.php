<?php

namespace App\Service;

use App\Entity\Message;
use App\Repository\MessageRepository;
use \DateTimeImmutable;
use \Exception;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class MessageQueryService
{
    public function __construct(
        private readonly MessageRepository $messageRepository,
    ) {
    }

    /**
     * @return Message[]
     * @throws UnprocessableEntityHttpException
     */
    public function findByEmail(?string $email = null): array
    {
        if (false === filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new UnprocessableEntityHttpException('Некорректный формат email.');
        }

        if (mb_strlen($email) > 100) {
            throw new UnprocessableEntityHttpException('Email должен содержать максимум 100 символов.');
        }

        return $this->messageRepository->findBy(
            ['email' => $email],
            ['createdAt' => 'DESC'],
        );
    }

    /**
     * @return Message[]
     * @throws UnprocessableEntityHttpException
     */
    public function findByIp(?string $ip = null): array
    {
        if (false === filter_var($ip, FILTER_VALIDATE_IP)) {
            throw new UnprocessableEntityHttpException('Некорректный формат IP-адреса.');
        }

        if (mb_strlen($ip) > 45) {
            throw new UnprocessableEntityHttpException('IP-адрес должен содержать максимум 45 символов.');
        }

        return $this->messageRepository->findBy(
            ['ip' => $ip],
            ['createdAt' => 'DESC'],
        );
    }

    /**
     * @return Message[]
     * @throws UnprocessableEntityHttpException
     */
    public function findLatest(int $limit = 50): array
    {
        if ($limit < 1 || $limit > 100) {
            throw new UnprocessableEntityHttpException('Параметр limit должен быть от 1 до 100.');
        }

        return $this->messageRepository->findBy(
            [],
            ['createdAt' => 'DESC'],
            $limit,
        );
    }

    /**
     * @throws UnprocessableEntityHttpException
     */
    public function countByCreatedAtBetween(string $from, string $to): int
    {
        if ('' === trim($from)) {
            throw new UnprocessableEntityHttpException('Параметр from обязателен.');
        }

        if ('' === trim($to)) {
            throw new UnprocessableEntityHttpException('Параметр to обязателен.');
        }

        try {
            $fromDate = new DateTimeImmutable($from);
            $toDate =  new DateTimeImmutable($to);
        } catch (Exception) {
            throw new UnprocessableEntityHttpException(sprintf('Некорректный формат даты'));
        }

        if ($fromDate > $toDate) {
            throw new UnprocessableEntityHttpException('Параметр from не может быть больше параметра to.');
        }

        $count = $this->messageRepository->createQueryBuilder('m')
            ->select('COUNT(m.id)')
            ->andWhere('m.createdAt >= :from')
            ->andWhere('m.createdAt <= :to')
            ->setParameter('from', $fromDate)
            ->setParameter('to', $toDate)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count;
    }

    /**
     * @return Message[]
     * @throws UnprocessableEntityHttpException
     */
    public function findByComment(?string $comment = null): array
    {
        if (empty($comment) || '' === trim($comment)) {
            throw new UnprocessableEntityHttpException('Параметр comment обязателен.');
        }

        if (mb_strlen($comment) > 255) {
            throw new UnprocessableEntityHttpException('Комментарий должен содержать максимум 255 символов.');
        }

        return $this->messageRepository->createQueryBuilder('m')
            ->andWhere('m.comment LIKE :comment')
            ->setParameter('comment', '%' . $comment . '%')
            ->orderBy('m.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
