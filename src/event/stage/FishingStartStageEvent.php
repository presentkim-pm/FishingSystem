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

namespace kim\present\system\fishing\event\stage;

use kim\present\system\fishing\event\FishingEvent;
use kim\present\system\fishing\session\FishingSession;
use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;

abstract class FishingStartStageEvent extends FishingEvent implements Cancellable{
    use CancellableTrait;

    public function __construct(
        FishingSession $fishingSession,
        private int $maxStageTicks,
    ){
        parent::__construct($fishingSession);
    }

    public function getMaxStageTicks() : int{
        return $this->maxStageTicks;
    }

    public function setMaxStageTicks(int $maxStageTicks) : void{
        $this->maxStageTicks = $maxStageTicks;
    }

}
