<?php

declare(strict_types=1);

namespace kim\present\system\fishing\tests;

use kim\present\system\fishing\loot\FishingLootTable;
use PHPUnit\Framework\TestCase;

final class FishingLootTableTest extends TestCase{

    public function testInvalidEntriesAreSkipped() : void{
        $logger = new class extends \SimpleLogger{
            public int $warnings = 0;

            public function warning($message){
                ++$this->warnings;
            }
        };
        $table = FishingLootTable::fromArray([
            "groups" => [
                "fish" => ["weight" => 1, "entries" => [
                    ["item" => "cod", "count" => ["min" => 2, "max" => 3]],
                    ["item" => "not_an_item"],
                    ["weight" => 1]
                ]],
                "empty" => ["weight" => 1, "entries" => []]
            ]
        ], $logger);

        self::assertSame(3, $logger->warnings);
        self::assertCount(1, $table->groups);
        $count = $table->rollItems()[0]->getCount();
        self::assertGreaterThanOrEqual(2, $count);
        self::assertLessThanOrEqual(3, $count);
        self::assertSame(0, $table->rollXp());
    }
}
