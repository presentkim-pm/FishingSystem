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

use kim\present\system\fishing\session\FishingSession;

final class FishingStartTeasesEvent extends FishingStartStageEvent{

    public function __construct(
        FishingSession $fishingSession,
        int $maxTicks,
        private float $fishDistance
    ){
        parent::__construct($fishingSession, $maxTicks);
    }

    public function getFishDistance() : float{
        return $this->fishDistance;
    }

    public function setFishDistance(float $fishDistance) : void{
        $this->fishDistance = $fishDistance;
    }

}
