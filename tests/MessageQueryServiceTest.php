<?php

namespace App\Tests;

use App\Repository\MessageRepository;
use App\Service\MessageQueryService;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class MessageQueryServiceTest extends TestCase
{
    public function testFindByEmailReturnsMessagesFromRepository(): void
    {
        $messages = [
            ['id' => 1, 'email' => 'ivan@example.com'],
        ];

        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['email' => 'ivan@example.com'], ['createdAt' => 'DESC'])
            ->willReturn($messages);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame($messages, $service->findByEmail('ivan@example.com'));
    }

    public function testFindByEmailThrowsWhenEmailIsMissing(): void
    {
        $this->assertFindByEmailThrows(null, 'Некорректный формат email.');
    }

    public function testFindByEmailThrowsWhenEmailIsEmpty(): void
    {
        $this->assertFindByEmailThrows('', 'Некорректный формат email.');
    }

    public function testFindByEmailThrowsWhenEmailIsInvalid(): void
    {
        $this->assertFindByEmailThrows('not-an-email', 'Некорректный формат email.');
    }

    public function testFindByEmailThrowsWhenEmailIsTooLong(): void
    {
        $email = str_repeat('a', 60) . '@' . str_repeat('b', 50) . '.com';

        $this->assertFindByEmailThrows(
            $email,
            'Email должен содержать максимум 100 символов.',
        );
    }

    public function testFindByIpReturnsMessagesFromRepository(): void
    {
        $messages = [
            ['id' => 1, 'ip' => '192.168.1.100'],
        ];

        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['ip' => '192.168.1.100'], ['createdAt' => 'DESC'])
            ->willReturn($messages);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame($messages, $service->findByIp('192.168.1.100'));
    }

    public function testFindByIpAcceptsIpv6(): void
    {
        $messages = [
            ['id' => 2, 'ip' => '2001:db8::1'],
        ];

        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('findBy')
            ->with(['ip' => '2001:db8::1'], ['createdAt' => 'DESC'])
            ->willReturn($messages);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame($messages, $service->findByIp('2001:db8::1'));
    }

    public function testFindByIpThrowsWhenIpIsMissing(): void
    {
        $this->assertFindByIpThrows(null, 'Некорректный формат IP-адреса.');
    }

    public function testFindByIpThrowsWhenIpIsEmpty(): void
    {
        $this->assertFindByIpThrows('', 'Некорректный формат IP-адреса.');
    }

    public function testFindByIpThrowsWhenIpIsInvalid(): void
    {
        $this->assertFindByIpThrows('not-an-ip', 'Некорректный формат IP-адреса.');
    }

    public function testFindLatestUsesDefaultLimit(): void
    {
        $messages = [
            ['id' => 1],
        ];

        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('findBy')
            ->with([], ['createdAt' => 'DESC'], 50)
            ->willReturn($messages);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame($messages, $service->findLatest());
    }

    public function testFindLatestUsesProvidedLimit(): void
    {
        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('findBy')
            ->with([], ['createdAt' => 'DESC'], 10)
            ->willReturn([]);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame([], $service->findLatest(10));
    }

    public function testFindLatestAcceptsMinimumLimit(): void
    {
        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('findBy')
            ->with([], ['createdAt' => 'DESC'], 1)
            ->willReturn([]);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame([], $service->findLatest(1));
    }

    public function testFindLatestAcceptsMaximumLimit(): void
    {
        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('findBy')
            ->with([], ['createdAt' => 'DESC'], 100)
            ->willReturn([]);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame([], $service->findLatest(100));
    }

    #[DataProvider('invalidLimits')]
    public function testFindLatestThrowsForInvalidLimit(int $limit): void
    {
        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->never())
            ->method('findBy');

        $service = new MessageQueryService($messageRepository);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Параметр limit должен быть от 1 до 100.');

        $service->findLatest($limit);
    }

    public static function invalidLimits(): array
    {
        return [
            'zero' => [0],
            'above maximum' => [101],
            'negative' => [-1],
        ];
    }

    public function testCountByCreatedAtBetweenReturnsIntegerCount(): void
    {
        $parameters = [];
        $where = [];
        $queryBuilder = $this->createCountQueryBuilder('42', $parameters, $where);

        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->with('m')
            ->willReturn($queryBuilder);

        $service = new MessageQueryService($messageRepository);

        $count = $service->countByCreatedAtBetween(
            '2026-01-01T00:00:00+00:00',
            '2026-12-31T23:59:59+00:00',
        );

        $this->assertSame(42, $count);
        $this->assertSame(
            ['m.createdAt >= :from', 'm.createdAt <= :to'],
            $where,
        );
        $this->assertSame(['from', 'to'], array_keys($parameters));
        $this->assertInstanceOf(DateTimeImmutable::class, $parameters['from']);
        $this->assertInstanceOf(DateTimeImmutable::class, $parameters['to']);
        $this->assertSame(
            '2026-01-01T00:00:00+00:00',
            $parameters['from']->format(DateTimeInterface::ATOM),
        );
        $this->assertSame(
            '2026-12-31T23:59:59+00:00',
            $parameters['to']->format(DateTimeInterface::ATOM),
        );
    }

    public function testCountByCreatedAtBetweenAllowsEqualDates(): void
    {
        $parameters = [];
        $where = [];
        $queryBuilder = $this->createCountQueryBuilder(0, $parameters, $where);

        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->with('m')
            ->willReturn($queryBuilder);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame(
            0,
            $service->countByCreatedAtBetween('2026-01-01', '2026-01-01'),
        );
    }

    public function testCountByCreatedAtBetweenThrowsWhenFromIsMissing(): void
    {
        $this->assertCountByCreatedAtBetweenThrows(
            '',
            '2026-01-01',
            'Параметр from обязателен.',
        );
    }

    public function testCountByCreatedAtBetweenThrowsWhenToIsMissing(): void
    {
        $this->assertCountByCreatedAtBetweenThrows(
            '2026-01-01',
            '   ',
            'Параметр to обязателен.',
        );
    }

    public function testCountByCreatedAtBetweenThrowsWhenFromIsInvalid(): void
    {
        $this->assertCountByCreatedAtBetweenThrows(
            'not-a-date',
            '2026-01-01',
            'Некорректный формат даты',
        );
    }

    public function testCountByCreatedAtBetweenThrowsWhenToIsInvalid(): void
    {
        $this->assertCountByCreatedAtBetweenThrows(
            '2026-01-01',
            'not-a-date',
            'Некорректный формат даты',
        );
    }

    public function testCountByCreatedAtBetweenThrowsWhenFromIsGreaterThanTo(): void
    {
        $this->assertCountByCreatedAtBetweenThrows(
            '2026-12-31',
            '2026-01-01',
            'Параметр from не может быть больше параметра to.',
        );
    }

    public function testFindByCommentReturnsMessagesFromQuery(): void
    {
        $messages = [
            ['id' => 1, 'comment' => 'Доставка завтра'],
        ];

        $parameters = [];
        $where = [];
        $orderBy = [];
        $queryBuilder = $this->createCommentQueryBuilder($messages, $parameters, $where, $orderBy);

        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->with('m')
            ->willReturn($queryBuilder);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame($messages, $service->findByComment('Доставка'));
        $this->assertSame(['m.comment LIKE :comment'], $where);
        $this->assertSame(['comment' => '%Доставка%'], $parameters);
        $this->assertSame([['m.createdAt', 'DESC']], $orderBy);
    }

    public function testFindByCommentAcceptsMaximumLength(): void
    {
        $comment = str_repeat('a', 255);

        $parameters = [];
        $where = [];
        $orderBy = [];
        $queryBuilder = $this->createCommentQueryBuilder([], $parameters, $where, $orderBy);

        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->once())
            ->method('createQueryBuilder')
            ->with('m')
            ->willReturn($queryBuilder);

        $service = new MessageQueryService($messageRepository);

        $this->assertSame([], $service->findByComment($comment));
    }

    public function testFindByCommentThrowsWhenCommentIsMissing(): void
    {
        $this->assertFindByCommentThrows(null, 'Параметр comment обязателен.');
    }

    public function testFindByCommentThrowsWhenCommentIsEmpty(): void
    {
        $this->assertFindByCommentThrows('', 'Параметр comment обязателен.');
    }

    public function testFindByCommentThrowsWhenCommentIsBlank(): void
    {
        $this->assertFindByCommentThrows('   ', 'Параметр comment обязателен.');
    }

    public function testFindByCommentThrowsWhenCommentIsTooLong(): void
    {
        $this->assertFindByCommentThrows(
            str_repeat('a', 256),
            'Комментарий должен содержать максимум 255 символов.',
        );
    }

    private function assertFindByEmailThrows(?string $email, string $message): void
    {
        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->never())
            ->method('findBy');

        $service = new MessageQueryService($messageRepository);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage($message);

        $service->findByEmail($email);
    }

    private function assertFindByIpThrows(?string $ip, string $message): void
    {
        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->never())
            ->method('findBy');

        $service = new MessageQueryService($messageRepository);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage($message);

        $service->findByIp($ip);
    }

    private function assertCountByCreatedAtBetweenThrows(
        string $from,
        string $to,
        string $message,
    ): void {
        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->never())
            ->method('createQueryBuilder');

        $service = new MessageQueryService($messageRepository);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage($message);

        $service->countByCreatedAtBetween($from, $to);
    }

    private function assertFindByCommentThrows(?string $comment, string $message): void
    {
        $messageRepository = $this->createMock(MessageRepository::class);
        $messageRepository
            ->expects($this->never())
            ->method('createQueryBuilder');

        $service = new MessageQueryService($messageRepository);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage($message);

        $service->findByComment($comment);
    }

    private function createCountQueryBuilder(
        mixed $count,
        array &$parameters,
        array &$where,
    ): QueryBuilder {
        $query = $this->createStub(Query::class);
        $query
            ->method('getSingleScalarResult')
            ->willReturn($count);

        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder
            ->method('select')
            ->willReturnSelf();
        $queryBuilder
            ->method('andWhere')
            ->willReturnCallback(function (string $condition) use (&$where, $queryBuilder): QueryBuilder {
                $where[] = $condition;

                return $queryBuilder;
            });
        $queryBuilder
            ->method('setParameter')
            ->willReturnCallback(function (string|int $key, mixed $value) use (&$parameters, $queryBuilder): QueryBuilder {
                $parameters[$key] = $value;

                return $queryBuilder;
            });
        $queryBuilder
            ->method('getQuery')
            ->willReturn($query);

        return $queryBuilder;
    }

    private function createCommentQueryBuilder(
        array $messages,
        array &$parameters,
        array &$where,
        array &$orderBy,
    ): QueryBuilder {
        $query = $this->createStub(Query::class);
        $query
            ->method('getResult')
            ->willReturn($messages);

        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder
            ->method('andWhere')
            ->willReturnCallback(function (string $condition) use (&$where, $queryBuilder): QueryBuilder {
                $where[] = $condition;

                return $queryBuilder;
            });
        $queryBuilder
            ->method('setParameter')
            ->willReturnCallback(function (string|int $key, mixed $value) use (&$parameters, $queryBuilder): QueryBuilder {
                $parameters[$key] = $value;

                return $queryBuilder;
            });
        $queryBuilder
            ->method('orderBy')
            ->willReturnCallback(function (string $sort, ?string $order) use (&$orderBy, $queryBuilder): QueryBuilder {
                $orderBy[] = [$sort, $order];

                return $queryBuilder;
            });
        $queryBuilder
            ->method('getQuery')
            ->willReturn($query);

        return $queryBuilder;
    }
}
