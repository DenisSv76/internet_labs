<?php

namespace App\Tests\Command;

use App\Command\GenerateApiKeyCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class GenerateApiKeyCommandTest extends TestCase
{
    public function testGenerateCommandReturnsKeyAndMatchingHash(): void
    {
        $tester = new CommandTester(new GenerateApiKeyCommand());
        $exitCode = $tester->execute([]);
        $output = $tester->getDisplay();

        self::assertSame(Command::SUCCESS, $exitCode);
        self::assertMatchesRegularExpression('/ak_[0-9a-f]{64}/', $output);

        preg_match('/(ak_[0-9a-f]{64})/', $output, $keyMatch);
        preg_match('/ADMIN_API_KEY_HASH=([0-9a-f]{64})/', $output, $hashMatch);

        self::assertNotEmpty($keyMatch);
        self::assertNotEmpty($hashMatch);
        self::assertSame(hash('sha256', $keyMatch[1]), $hashMatch[1]);
    }

    public function testGenerateCommandProducesDifferentKeys(): void
    {
        $first = new CommandTester(new GenerateApiKeyCommand());
        $first->execute([]);

        $second = new CommandTester(new GenerateApiKeyCommand());
        $second->execute([]);

        preg_match('/(ak_[0-9a-f]{64})/', $first->getDisplay(), $firstKey);
        preg_match('/(ak_[0-9a-f]{64})/', $second->getDisplay(), $secondKey);

        self::assertNotEmpty($firstKey);
        self::assertNotEmpty($secondKey);
        self::assertNotSame($firstKey[1], $secondKey[1]);
    }
}
