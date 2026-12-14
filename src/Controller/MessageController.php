<?php

namespace App\Controller;

use App\Service\MessageQueryService;
use App\Service\MessageService;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class MessageController extends AbstractController
{
    public function __construct(
        private readonly MessageQueryService $messageQueryService,
        private readonly MessageService $messageService,
    ) {
    }

    #[Route('/api/messages/by-email', name: 'api_messages_by_email', methods: ['GET'])]
    #[OA\Get(
        path: '/api/messages/by-email',
        summary: 'Поиск сообщений по email получателя',
        tags: ['Messages'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'email',
                description: 'Email получателя',
                in: 'query',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'email',
                    example: 'ivan@example.com'
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список сообщений',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(type: 'object')
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Некорректный email'
            ),
            new OA\Response(
                response: 401,
                description: 'Неавторизованный запрос'
            ),
            new OA\Response(
                response: 403,
                description: 'Доступ запрещён'
            ),
        ]
    )]
    public function findByEmail(Request $request): JsonResponse
    {
        $email = $request->query->get('email');
        $messages = $this->messageQueryService->findByEmail($email);

        return $this->json($messages);
    }

    #[Route('/api/messages/by-ip', name: 'api_messages_by_ip', methods: ['GET'])]
    #[OA\Get(
        path: '/api/messages/by-ip',
        summary: 'Поиск сообщений по IP отправителя',
        tags: ['Messages'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'ip',
                description: 'IP-адрес отправителя',
                in: 'query',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    example: '192.168.1.100'
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список сообщений',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(type: 'object')
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Некорректный IP-адрес'
            ),
            new OA\Response(
                response: 401,
                description: 'Неавторизованный запрос'
            ),
            new OA\Response(
                response: 403,
                description: 'Доступ запрещён'
            ),
        ]
    )]
    public function findByIp(Request $request): JsonResponse
    {
        $ip = $request->query->get('ip');
        $messages = $this->messageQueryService->findByIp($ip);

        return $this->json($messages);
    }

    #[Route('/api/messages/latest', name: 'api_messages_latest', methods: ['GET'])]
    #[OA\Get(
        path: '/api/messages/latest',
        summary: 'Последние сообщения',
        tags: ['Messages'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'limit',
                description: 'Количество сообщений',
                in: 'query',
                required: false,
                schema: new OA\Schema(
                    type: 'integer',
                    default: 50,
                    minimum: 1,
                    maximum: 100,
                    example: 50
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список последних сообщений',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(type: 'object')
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Некорректное значение limit'
            ),
            new OA\Response(
                response: 401,
                description: 'Неавторизованный запрос'
            ),
            new OA\Response(
                response: 403,
                description: 'Доступ запрещён'
            ),
        ]
    )]
    public function findLatest(Request $request): JsonResponse
    {
        $limit = $request->query->get('limit', 50);
        $limit = is_numeric($limit) ? (int) $limit : 0;
        $messages = $this->messageQueryService->findLatest($limit);

        return $this->json($messages);
    }

    #[Route('/api/messages/count', name: 'api_messages_count_by_created_at_between', methods: ['GET'])]
    #[OA\Get(
        path: '/api/messages/count',
        summary: 'Количество сообщений за период',
        tags: ['Messages'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'from',
                description: 'Начало периода',
                in: 'query',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date-time',
                    example: '2026-01-01T00:00:00+00:00'
                )
            ),
            new OA\Parameter(
                name: 'to',
                description: 'Конец периода',
                in: 'query',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    format: 'date-time',
                    example: '2026-12-31T23:59:59+00:00'
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Количество сообщений за период',
                content: new OA\JsonContent(
                    type: 'object',
                    properties: [
                        new OA\Property(
                            property: 'count',
                            type: 'integer',
                            example: 42
                        ),
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Некорректный период'
            ),
            new OA\Response(
                response: 401,
                description: 'Неавторизованный запрос'
            ),
            new OA\Response(
                response: 403,
                description: 'Доступ запрещён'
            ),
        ]
    )]
    public function countByCreatedAtBetween(Request $request): JsonResponse
    {
        $from = $request->query->get('from');
        $from = is_string($from) ? $from : '';

        $to = $request->query->get('to');
        $to = is_string($to) ? $to : '';

        $count = $this->messageQueryService->countByCreatedAtBetween($from, $to);

        return $this->json(['count' => $count]);
    }

    #[Route('/api/messages/by-comment', name: 'api_messages_by_comment', methods: ['GET'])]
    #[OA\Get(
        path: '/api/messages/by-comment',
        summary: 'Поиск сообщений по комментарию',
        tags: ['Messages'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'comment',
                description: 'Текст комментария',
                in: 'query',
                required: true,
                schema: new OA\Schema(
                    type: 'string',
                    example: 'Текст сообщения'
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Список сообщений',
                content: new OA\JsonContent(
                    type: 'array',
                    items: new OA\Items(type: 'object')
                )
            ),
            new OA\Response(
                response: 422,
                description: 'Некорректный комментарий'
            ),
            new OA\Response(
                response: 401,
                description: 'Неавторизованный запрос'
            ),
            new OA\Response(
                response: 403,
                description: 'Доступ запрещён'
            ),
        ]
    )]
    public function findByComment(Request $request): JsonResponse
    {
        $comment = $request->query->get('comment');

        return $this->json($this->messageQueryService->findByComment($comment));
    }

    #[Route('/api/messages/{id}', name: 'api_messages_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    #[OA\Delete(
        path: '/api/messages/{id}',
        summary: 'Удаление сообщения',
        tags: ['Messages'],
        security: [['bearerAuth' => []]],
        parameters: [
            new OA\Parameter(
                name: 'id',
                description: 'ID сообщения',
                in: 'path',
                required: true,
                schema: new OA\Schema(
                    type: 'integer',
                    example: 1
                )
            ),
        ],
        responses: [
            new OA\Response(
                response: 204,
                description: 'Сообщение удалено'
            ),
            new OA\Response(
                response: 401,
                description: 'Неавторизованный запрос'
            ),
            new OA\Response(
                response: 403,
                description: 'Доступ запрещён'
            ),
            new OA\Response(
                response: 404,
                description: 'Сообщение не найдено'
            ),
        ]
    )]
    public function delete(int $id): Response
    {
        $this->messageService->deleteMessage($id);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
