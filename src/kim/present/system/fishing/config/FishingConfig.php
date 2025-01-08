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

interface FishingConfig{

    public function getWaitStageTick(FishingSession $fishingSession) : int;

    public function getTeasesStageTick(FishingSession $fishingSession) : int;

    public function getTeasesStageDistance(FishingSession $fishingSession) : float;

    public function getBitesStageTick(FishingSession $fishingSession) : int;

    public function isAutoRetryEnabled(FishingSession $fishingSession) : bool;

    public function isRodDamageEnabled() : bool;

}
