<?php

namespace App\Security;

use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\InMemoryUser;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

class ApiKeyHandler implements AccessTokenHandlerInterface
{
    private readonly string $apiKeyHash;

    public function __construct(#[\SensitiveParameter] string $apiKeyHash,)
    {
        $apiKeyHash = strtolower(trim($apiKeyHash));

        if ('' !== $apiKeyHash && !preg_match('/^[a-f0-9]{64}$/', $apiKeyHash)) {
            throw new \InvalidArgumentException(
                'ADMIN_API_KEY_HASH должен быть SHA-256 хешем в hex-формате.'
            );
        }

        $this->apiKeyHash = $apiKeyHash;
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken,): UserBadge
    {
        if ('' === $this->apiKeyHash) {
            throw new BadCredentialsException('Invalid API key.');
        }

        if (!hash_equals($this->apiKeyHash, hash('sha256', $accessToken))) {
            throw new BadCredentialsException('Invalid API key.');
        }

        return new UserBadge(
            'admin',
            static fn (string $identifier) => new InMemoryUser(
                $identifier,
                null,
                ['ROLE_ADMIN'],
            ),
        );
    }
}
