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
use pocketmine\item\StringToItemParser;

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
        if(count($this->groups) === 0){
            return [];
        }

        return [self::pickWeighted($this->groups)->pickEntry()->createItem()];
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
                $groups[] = new FishingLootGroup((int) ($groupData["weight"] ?? 1), $entries);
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

    private static function parseEntry(mixed $entryData) : FishingLootEntry{
        if(!is_array($entryData) || !is_string($entryData["item"] ?? null)){
            throw new \InvalidArgumentException("An entry needs an \"item\" name");
        }

        $item = StringToItemParser::getInstance()->parse($entryData["item"]);
        if($item === null){
            throw new \InvalidArgumentException("Unknown item \"{$entryData["item"]}\"");
        }

        $count = $entryData["count"] ?? 1;
        [$minCount, $maxCount] = is_array($count)
            ? [(int) ($count["min"] ?? 1), (int) ($count["max"] ?? $count["min"] ?? 1)]
            : [(int) $count, (int) $count];

        return new FishingLootEntry($item, (int) ($entryData["weight"] ?? 1), $minCount, $maxCount);
    }
}
