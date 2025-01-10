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

use kim\present\system\fishing\entity\DefaultFishingHook;
use kim\present\system\fishing\entity\FishingHook;
use kim\present\system\fishing\session\FishingSession;
use pocketmine\event\Event;
use pocketmine\item\FishingRod;
use pocketmine\player\Player;

abstract class FishingEvent extends Event{

    public function __construct(
        protected FishingSession $fishingSession,
    ){}

    public function getFishingSession() : FishingSession{
        return $this->fishingSession;
    }

    public function getPlayer() : Player{
        return $this->fishingSession->getPlayer();
    }

    public function getFishingHook() : FishingHook{
        return $this->fishingSession->getFishingHook();
    }

    public function getFishingRod() : FishingRod{
        return $this->fishingSession->getFishingRod();
    }

}
