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

use kim\present\utils\itemserialize\ItemSpec;
use pocketmine\item\Item;

/**
 * Loot given on a successful fishing.
 * One group is picked by weight, then one entry of that group is picked by weight.
 */
final readonly class FishingLootTable{

    /** @param FishingLootGroup[] $groups */
    public function __construct(
        public array $groups,
        public int $minXp = 0,
        public int $maxXp = 0
    ){
        if($minXp < 0 || $maxXp < $minXp){
            throw new \InvalidArgumentException("Invalid xp range $minXp-$maxXp");
        }
    }

    /** @return Item[] */
    public function rollItems() : array{
        return $this->roll()->items;
    }

    /** Roll the items and tell whether they are treasure */
    public function roll() : FishingLootResult{
        if(count($this->groups) === 0){
            return new FishingLootResult([], false);
        }

        $group = self::pickWeighted($this->groups);
        return new FishingLootResult([$group->pickEntry()->createItem()], $group->treasure);
    }

    public function rollXp() : int{
        return mt_rand($this->minXp, $this->maxXp);
    }

    /**
     * @template T of FishingLootGroup|FishingLootEntry
     * @param T[] $candidates non-empty list of weighted candidates
     *
     * @return T
     */
    public static function pickWeighted(array $candidates) : FishingLootGroup|FishingLootEntry{
        $total = 0;
        foreach($candidates as $candidate){
            $total += $candidate->weight;
        }

        $roll = mt_rand(1, $total);
        foreach($candidates as $candidate){
            $roll -= $candidate->weight;
            if($roll <= 0){
                return $candidate;
            }
        }
        throw new \AssertionError("Unreachable");
    }

    /**
     * Parse the `loot-table` section of config.yml.
     * Invalid groups and entries are skipped with a warning instead of failing the whole table.
     *
     * @param array<mixed> $data
     */
    public static function fromArray(array $data, \Logger $logger) : self{
        $groups = [];
        foreach((array) ($data["groups"] ?? []) as $groupName => $groupData){
            if(!is_array($groupData)){
                $logger->warning("Loot group \"$groupName\" is not a map, skipped");
                continue;
            }

            $entries = [];
            foreach((array) ($groupData["entries"] ?? []) as $index => $entryData){
                try{
                    $entries[] = self::parseEntry($entryData);
                }catch(\InvalidArgumentException $e){
                    $logger->warning("Loot entry #$index of group \"$groupName\" skipped: " . $e->getMessage());
                }
            }

            try{
                // A group named "treasure" is a treasure group unless the config says otherwise
                $treasure = (bool) ($groupData["treasure"] ?? ((string) $groupName === "treasure"));
                $groups[] = new FishingLootGroup((int) ($groupData["weight"] ?? 1), $entries, $treasure);
            }catch(\InvalidArgumentException $e){
                $logger->warning("Loot group \"$groupName\" skipped: " . $e->getMessage());
            }
        }

        $minXp = (int) ($data["xp"]["min"] ?? 0);
        $maxXp = (int) ($data["xp"]["max"] ?? $minXp);
        try{
            return new self($groups, $minXp, $maxXp);
        }catch(\InvalidArgumentException $e){
            $logger->warning("Loot xp range skipped: " . $e->getMessage());
            return new self($groups);
        }
    }

    /** @throws \InvalidArgumentException */
    private static function parseEntry(mixed $entryData) : FishingLootEntry{
        $spec = ItemSpec::fromConfig($entryData);
        $weight = is_array($entryData) ? (int) ($entryData["weight"] ?? 1) : 1;
        return new FishingLootEntry($spec->getItem(), $weight, $spec->minCount, $spec->maxCount);
    }
}
