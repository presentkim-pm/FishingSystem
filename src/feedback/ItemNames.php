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

namespace kim\present\system\fishing\feedback;

use pocketmine\item\Item;
use pocketmine\world\format\io\GlobalItemDataHandlers;

/** Finds how the name of an item can be shown to the client in the language of the client */
final class ItemNames{

    /**
     * Vanilla items whose name the client translates with the key `item.<id>.name`.
     * Block items, potions and dyes use other keys, so they are named by the server instead.
     */
    private const CLIENT_TRANSLATED = [
        "minecraft:cod" => true,
        "minecraft:salmon" => true,
        "minecraft:tropical_fish" => true,
        "minecraft:pufferfish" => true,
        "minecraft:bowl" => true,
        "minecraft:fishing_rod" => true,
        "minecraft:leather" => true,
        "minecraft:leather_boots" => true,
        "minecraft:rotten_flesh" => true,
        "minecraft:stick" => true,
        "minecraft:string" => true,
        "minecraft:bone" => true,
        "minecraft:bow" => true,
        "minecraft:name_tag" => true,
        "minecraft:nautilus_shell" => true
    ];

    private function __construct(){}

    /**
     * Returns the client translation key of the item name (`%item.<id>.name`),
     * or null when the item has a custom name or the client key is not known.
     */
    public static function getClientKey(Item $item) : ?string{
        if($item->hasCustomName()){
            return null;
        }

        try{
            $data = GlobalItemDataHandlers::getSerializer()->serializeType($item);
        }catch(\Throwable){
            return null; // the item is not a registered vanilla item
        }
        $name = $data->getName();
        if($data->getMeta() !== 0 || !isset(self::CLIENT_TRANSLATED[$name])){
            return null;
        }
        return "%item." . substr($name, strlen("minecraft:")) . ".name";
    }
}
