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

/** A group of loot entries, picked by its weight before one of its entries is picked */
final readonly class FishingLootGroup{

    /**
     * @param FishingLootEntry[] $entries
     * @param bool               $treasure Whether the entries of this group are treasures (announced differently)
     */
    public function __construct(
        public int $weight,
        public array $entries,
        public bool $treasure = false
    ){
        if($weight < 1){
            throw new \InvalidArgumentException("Weight must be at least 1, got $weight");
        }
        if(count($entries) === 0){
            throw new \InvalidArgumentException("A loot group needs at least one entry");
        }
    }

    public function pickEntry() : FishingLootEntry{
        return FishingLootTable::pickWeighted($this->entries);
    }
}
