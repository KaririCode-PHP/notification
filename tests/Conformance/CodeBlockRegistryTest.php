<?php

declare(strict_types=1);

namespace KaririCode\Notification\Tests\Conformance;

use KaririCode\Exception\ErrorCodeTable;
use KaririCode\Notification\Exception\NotificationCode;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NotificationCode against the ecosystem registry of record, CODE-BLOCKS.md of
 * kariricode/exception, read from the installed package (ADR-005).
 */
#[CoversNothing]
final class CodeBlockRegistryTest extends TestCase
{
    private const string REGISTRY = __DIR__ . '/../../vendor/kariricode/exception/CODE-BLOCKS.md';

    #[Test]
    public function notificationCodeIsAValidCodeTable(): void
    {
        $table = new ErrorCodeTable(NotificationCode::class);

        self::assertSame('NT', $table->prefix);
        self::assertSame([4200, 4299], [$table->block->first, $table->block->last]);
    }

    #[Test]
    public function theRegistryGivesThisPackageItsBlockAndPrefix(): void
    {
        $rows = array_values(array_filter(
            file(self::REGISTRY, FILE_IGNORE_NEW_LINES) ?: [],
            static fn(string $line): bool => str_contains($line, '| kariricode/notification |'),
        ));

        self::assertCount(1, $rows, 'one block for kariricode/notification');
        self::assertMatchesRegularExpression('/\A\| 4200–4299 \| NT \| kariricode\/notification \| (released|claimed) \|/u', $rows[0]);
    }

    #[Test]
    public function codesFollowTheDocumentedLayout(): void
    {
        $ranges = [
            'a notification and a recipient' => [4200, 4219],
            "the notifier's channels" => [4220, 4239],
        ];

        foreach (NotificationCode::cases() as $case) {
            $inRange = array_filter($ranges, static fn(array $range): bool => $case->value >= $range[0] && $case->value <= $range[1]);
            self::assertCount(1, $inRange, $case->name . ' sits in a documented range');
        }
    }
}
