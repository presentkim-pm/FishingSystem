<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\system\fishing\config;

use kim\present\system\fishing\session\FishingSession;
use pocketmine\data\bedrock\EnchantmentIdMap;
use pocketmine\data\bedrock\EnchantmentIds;
use pocketmine\item\Item;

use function max;
use function mt_rand;
use function mt_getrandmax;

class LureFishingConfig implements FishingConfig{

    public function __construct(
        protected int $waitStageTickMin,
        protected int $waitStageTickMax,
        protected int $teasesStageTickMin,
        protected int $teasesStageTickMax,
        protected float $teasesStageDistanceMin,
        protected float $teasesStageDistanceMax,
        protected int $bitesStageTickMin,
        protected int $bitesStageTickMax,
        protected bool $autoRetryEnabled,
        protected bool $rodDamageEnabled
    ){}

    public function getWaitStageTick(FishingSession $fishingSession) : int{
        $baseMin = $this->waitStageTickMin;
        $baseMax = $this->waitStageTickMax;

        $rod = $fishingSession->getFishingRod();
        $lureLevel = $this->getLureEnchantmentLevel($rod);
        if($lureLevel > 0){
            $reductionPerLevel = 100; // 5 seconds per level
            $totalReduction = $reductionPerLevel * $lureLevel;

            $baseMin = max(0, $baseMin - $totalReduction);
            $baseMax = max($baseMin, $baseMax - $totalReduction);
        }

        return mt_rand($baseMin, $baseMax);
    }

    public function getTeasesStageTick(FishingSession $fishingSession) : int{
        return mt_rand($this->teasesStageTickMin, $this->teasesStageTickMax);
    }

    public function getTeasesStageDistance(FishingSession $fishingSession) : float{
        $base = $this->teasesStageDistanceMax - $this->teasesStageDistanceMin;
        return ((mt_rand() / mt_getrandmax()) * $base) + $this->teasesStageDistanceMin;
    }

    public function getBitesStageTick(FishingSession $fishingSession) : int{
        return mt_rand($this->bitesStageTickMin, $this->bitesStageTickMax);
    }

    public function isAutoRetryEnabled(FishingSession $fishingSession) : bool{
        return $this->autoRetryEnabled;
    }

    public function isRodDamageEnabled() : bool{
        return $this->rodDamageEnabled;
    }

    protected function getLureEnchantmentLevel(Item $item) : int{
        foreach($item->getEnchantments() as $enchantmentInstance){
            $enchantment = $enchantmentInstance->getType();
            $id = EnchantmentIdMap::getInstance()->toId($enchantment);
            if($id === EnchantmentIds::LURE){
                return $enchantmentInstance->getLevel();
            }
        }

        return 0;
    }
}

