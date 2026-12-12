<?php

namespace App\Tests\Security;

use App\Security\ApiKeyHandler;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;

class ApiKeyHandlerTest extends TestCase
{
    private const TEST_KEY = 'test-admin-key';

    public function testValidKeyReturnsAdminUser(): void
    {
        $handler = new ApiKeyHandler(hash('sha256', self::TEST_KEY));

        $user = $handler->getUserBadgeFrom(self::TEST_KEY)->getUser();

        self::assertSame('admin', $user->getUserIdentifier());
        self::assertSame(['ROLE_ADMIN'], $user->getRoles());
    }

    public function testUppercaseConfiguredHashIsAccepted(): void
    {
        $handler = new ApiKeyHandler(strtoupper(hash('sha256', self::TEST_KEY)));

        $user = $handler->getUserBadgeFrom(self::TEST_KEY)->getUser();

        self::assertSame('admin', $user->getUserIdentifier());
        self::assertSame(['ROLE_ADMIN'], $user->getRoles());
    }

    public function testInvalidKeyThrowsBadCredentialsException(): void
    {
        $handler = new ApiKeyHandler(hash('sha256', self::TEST_KEY));

        $this->expectException(BadCredentialsException::class);
        $handler->getUserBadgeFrom('wrong-key');
    }

    public function testKeyWithTrailingWhitespaceIsRejected(): void
    {
        $handler = new ApiKeyHandler(hash('sha256', self::TEST_KEY));

        $this->expectException(BadCredentialsException::class);
        $handler->getUserBadgeFrom(self::TEST_KEY.' ');
    }

    public function testEmptyConfiguredHashRejectsAnyKey(): void
    {
        $handler = new ApiKeyHandler('');

        $this->expectException(BadCredentialsException::class);
        $handler->getUserBadgeFrom(self::TEST_KEY);
    }

    public function testInvalidConfiguredHashThrowsInvalidArgumentException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ApiKeyHandler('not-a-sha256-hash');
    }

    public function testExceptionMessageDoesNotContainProvidedKey(): void
    {
        $handler = new ApiKeyHandler(hash('sha256', self::TEST_KEY));

        try {
            $handler->getUserBadgeFrom('super-secret-wrong-key');
            self::fail('Ожидалось BadCredentialsException');
        } catch (BadCredentialsException $exception) {
            self::assertStringNotContainsString(
                'super-secret-wrong-key',
                $exception->getMessage(),
            );
        }
    }
}
