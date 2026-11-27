<?php

declare(strict_types=1);

namespace kim\present\system\fishing\tests;

use kim\present\system\fishing\config\DefaultFishingConfig;
use kim\present\system\fishing\config\LureFishingConfig;
use kim\present\system\fishing\entity\DefaultFishingHook;
use kim\present\system\fishing\entity\FishingHook;
use kim\present\system\fishing\session\FishingSession;
use PHPUnit\Framework\TestCase;
use pocketmine\data\bedrock\EnchantmentIdMap;
use pocketmine\data\bedrock\EnchantmentIds;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\ItemFlags;
use pocketmine\item\enchantment\Rarity;
use pocketmine\item\FishingRod;
use pocketmine\item\ItemIdentifier;
use pocketmine\item\ItemTypeIds;

final class FishingConfigTest extends TestCase{

    private static function session(FishingRod $rod) : FishingSession{
        $ref = new \ReflectionClass(FishingSession::class);
        $session = $ref->newInstanceWithoutConstructor();
        $prop = $ref->getProperty('fishingRod');
        $prop->setValue($session, $rod);
        return $session;
    }

    private static function rod() : FishingRod{
        return new FishingRod(new ItemIdentifier(ItemTypeIds::FISHING_ROD), "Fishing Rod", []);
    }

    public function testDefaultConfigStaysInRange() : void{
        $config = new DefaultFishingConfig(100, 600, 40, 100, 2.0, 5.0, 40, 80, true, false);
        $session = self::session(self::rod());
        for($i = 0; $i < 200; ++$i){
            self::assertGreaterThanOrEqual(100, $config->getWaitStageTick($session));
            self::assertLessThanOrEqual(600, $config->getWaitStageTick($session));
            self::assertGreaterThanOrEqual(40, $config->getTeasesStageTick($session));
            self::assertLessThanOrEqual(100, $config->getTeasesStageTick($session));
            $distance = $config->getTeasesStageDistance($session);
            self::assertGreaterThanOrEqual(2.0, $distance);
            self::assertLessThanOrEqual(5.0, $distance);
            self::assertGreaterThanOrEqual(40, $config->getBitesStageTick($session));
            self::assertLessThanOrEqual(80, $config->getBitesStageTick($session));
        }
        self::assertTrue($config->isAutoRetryEnabled($session));
        self::assertFalse($config->isRodDamageEnabled());
    }

    public function testLureReducesWaitStage() : void{
        $idMap = EnchantmentIdMap::getInstance();
        try{
            $lure = $idMap->fromId(EnchantmentIds::LURE);
        }catch(\InvalidArgumentException){
            $lure = null;
        }
        if($lure === null){
            $lure = new Enchantment("Lure", Rarity::RARE, ItemFlags::FISHING_ROD, ItemFlags::NONE, 3);
            $idMap->register(EnchantmentIds::LURE, $lure);
        }

        $config = new LureFishingConfig(100, 600, 40, 100, 2.0, 5.0, 40, 80, true, true);

        $plain = self::session(self::rod());
        $rod = self::rod();
        $rod->addEnchantment(new EnchantmentInstance($lure, 2));
        $lured = self::session($rod);

        for($i = 0; $i < 200; ++$i){
            self::assertGreaterThanOrEqual(100, $config->getWaitStageTick($plain));
            // 2 levels = 200 ticks reduction: min is clamped to 0, max is 600 - 200
            self::assertLessThanOrEqual(400, $config->getWaitStageTick($lured));
        }
    }

    public function testStageConstantsAreDistinct() : void{
        $stages = [
            FishingHook::STAGE_STUCK,
            FishingHook::STAGE_SETTLE,
            FishingHook::STAGE_WAIT,
            FishingHook::STAGE_TEASES,
            FishingHook::STAGE_BITES,
        ];
        self::assertCount(5, array_unique($stages));
        self::assertSame(32.0, DefaultFishingHook::MAX_PLAYER_DISTANCE);
    }
}
