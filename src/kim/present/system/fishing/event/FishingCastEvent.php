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

namespace kim\present\system\fishing\event;

use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\event\Event;
use pocketmine\item\FishingRod;
use pocketmine\player\Player;

final class FishingCastEvent extends Event implements Cancellable{

    use CancellableTrait;

    public function __construct(
        private Player $player,
        private FishingRod $fishingRod
    ){}

    /** @return Player The player who is casting the fishing rod */
    public function getPlayer() : Player{
        return $this->player;
    }

    /**
     * This item represents the fishing rod used for this cast.
     *
     * @return FishingRod The fishing rod item
     */
    public function getFishingRod() : FishingRod{
        return $this->fishingRod;
    }

    /**
     * @param FishingRod $fishingRod The fishing rod item to be used for this cast
     */
    public function setFishingRod(FishingRod $fishingRod) : void{
        $this->fishingRod = $fishingRod;
    }
}

