<?php

declare(strict_types=1);

namespace kim\present\system\fishing\tests;

use kim\present\system\fishing\feedback\ItemNames;
use PHPUnit\Framework\TestCase;
use pocketmine\item\VanillaItems;

final class ItemNamesTest extends TestCase{

    public function testVanillaItemUsesClientKey() : void{
        self::assertSame("%item.cod.name", ItemNames::getClientKey(VanillaItems::RAW_FISH()));
        self::assertSame("%item.name_tag.name", ItemNames::getClientKey(VanillaItems::NAME_TAG()));
    }

    public function testCustomNameAndUnlistedItemUseServerName() : void{
        self::assertNull(ItemNames::getClientKey(VanillaItems::RAW_FISH()->setCustomName("Big Fish")));
        self::assertNull(ItemNames::getClientKey(VanillaItems::DYE()));
    }
}
