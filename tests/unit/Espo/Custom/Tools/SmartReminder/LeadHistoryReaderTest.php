<?php

namespace tests\unit\Espo\Custom\Tools\SmartReminder;

use DateTimeImmutable;
use DateTimeZone;
use Espo\Custom\Tools\SmartReminder\LeadHistoryReader;
use Espo\ORM\EntityManager;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class LeadHistoryReaderTest extends TestCase
{
    public function testReadLastContactedBatchSkipsQueryForEmptyOrBlankIds(): void
    {
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->expects($this->never())->method('getPDO');

        $reader = new LeadHistoryReader($entityManager);

        $this->assertSame([], $reader->readLastContactedBatch([]));
        $this->assertSame([], $reader->readLastContactedBatch(['', '   ']));
    }

    public function testReadLastContactedBatchDeduplicatesIdsAndMapsTimestamps(): void
    {
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->expects($this->once())
            ->method('execute')
            ->with([
                'lead-1', 'lead-2',
                'lead-1', 'lead-2',
                'lead-1', 'lead-2',
                'lead-1', 'lead-2',
            ])
            ->willReturn(true);

        $stmt->expects($this->exactly(3))
            ->method('fetch')
            ->with(PDO::FETCH_ASSOC)
            ->willReturnOnConsecutiveCalls(
                ['parent_id' => 'lead-1', 'last_contact_at' => '2026-12-01 09:30:00'],
                ['parent_id' => 'ignored-lead', 'last_contact_at' => '2026-12-02 10:00:00'],
                false
            );

        $pdo = $this->createMock(PDO::class);
        $pdo->expects($this->once())
            ->method('prepare')
            ->with($this->callback(static function (string $sql): bool {
                return str_contains($sql, 'FROM "call"')
                    && str_contains($sql, 'FROM "meeting"')
                    && str_contains($sql, 'FROM "email"')
                    && str_contains($sql, 'FROM "task"')
                    && str_contains($sql, 'GROUP BY parent_id');
            }))
            ->willReturn($stmt);

        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->expects($this->once())->method('getPDO')->willReturn($pdo);

        $reader = new LeadHistoryReader($entityManager);
        $result = $reader->readLastContactedBatch([' lead-1 ', 'lead-1', '', 'lead-2']);

        $this->assertArrayHasKey('lead-1', $result);
        $this->assertArrayHasKey('lead-2', $result);
        $this->assertArrayNotHasKey('ignored-lead', $result);
        $this->assertInstanceOf(DateTimeImmutable::class, $result['lead-1']);
        $this->assertSame(
            '2026-12-01T09:30:00+00:00',
            $result['lead-1']->setTimezone(new DateTimeZone('UTC'))->format(DateTimeImmutable::ATOM)
        );
        $this->assertNull($result['lead-2']);
    }

    public function testReadLastContactedBatchFallsBackToNullsWhenPdoFails(): void
    {
        $entityManager = $this->createMock(EntityManager::class);
        $entityManager->expects($this->once())
            ->method('getPDO')
            ->willThrowException(new RuntimeException('Database unavailable'));

        $reader = new LeadHistoryReader($entityManager);
        $result = $reader->readLastContactedBatch(['lead-1', 'lead-2']);

        $this->assertSame([
            'lead-1' => null,
            'lead-2' => null,
        ], $result);
    }
}
