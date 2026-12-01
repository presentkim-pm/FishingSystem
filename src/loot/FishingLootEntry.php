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

namespace kim\present\system\fishing\loot;

use pocketmine\item\Item;

/** An item that can be caught, with its weight in the group and the count range */
final readonly class FishingLootEntry{

    public function __construct(
        private Item $item,
        public int $weight,
        public int $minCount = 1,
        public int $maxCount = 1
    ){
        if($weight < 1){
            throw new \InvalidArgumentException("Weight must be at least 1, got $weight");
        }
        if($minCount < 1 || $maxCount < $minCount){
            throw new \InvalidArgumentException("Invalid count range $minCount-$maxCount");
        }
    }

    public function getItem() : Item{
        return clone $this->item;
    }

    /** Create a new item stack with a random count in the range */
    public function createItem() : Item{
        return $this->getItem()->setCount(mt_rand($this->minCount, $this->maxCount));
    }
}
