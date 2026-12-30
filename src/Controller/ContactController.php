<?php

namespace App\Controller;

use App\DTO\MessageDto;
use App\Service\MessageService;
use App\Service\RateLimiterService;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ContactController extends AbstractController
{
    public function __construct(
        private readonly RateLimiterService $rateLimiterService,
        private readonly MessageService $messageService,
        private readonly ValidatorInterface $validator,
    )
    {}

    #[Route('/api/contact', name: 'api_contact', methods: ['POST'])]
    #[OA\Post(
        path: '/api/contact',
        summary: 'Отправка формы обратной связи',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', description: 'Имя', type: 'string', example: 'Иван'),
                    new OA\Property(property: 'phone', description: 'Телефон', type: 'string', example: '+79991234567'),
                    new OA\Property(property: 'email', description: 'Email', type: 'string', example: 'ivan@example.com'),
                    new OA\Property(property: 'comment', description: 'Комментарий', type: 'string', example: 'Текст сообщения'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Успешный ответ'),
        ]
    )]
    public function contact(Request $request): JsonResponse
    {
        $messageDto = $this->createMessageDto($request);
        $violations = $this->validator->validate($messageDto);

        if (count($violations) > 0) {
            throw new UnprocessableEntityHttpException((string) $violations);
        }

        // Исключения (422, 429, 500) обрабатываются глобальным ExceptionListener
        $this->rateLimiterService->consumeOrThrow($messageDto->ip);
        $id = $this->messageService->sendMessage($messageDto);

        return new JsonResponse(['message_id' => $id]);
    }

    private function createMessageDto(Request $request): MessageDto
    {
        try {
            $payload = json_decode(
                $request->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (\JsonException) {
            throw new BadRequestHttpException('Некорректный JSON в теле запроса.');
        }

        if (!is_array($payload)) {
            throw new BadRequestHttpException('Тело запроса должно быть JSON-объектом.');
        }

        return new MessageDto(
            is_string($payload['name'] ?? null) ? $payload['name'] : null,
            is_string($payload['email'] ?? null) ? $payload['email'] : null,
            is_string($payload['phone'] ?? null) ? $payload['phone'] : null,
            is_string($payload['comment'] ?? null) ? $payload['comment'] : null,
            $request->getClientIp(),
            $request->headers->get('User-Agent'),
        );
    }
}
