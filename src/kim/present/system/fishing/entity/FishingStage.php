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

namespace kim\present\system\fishing\entity;

interface FishingStage{

    /** @var int Stage in which the hook is stuck */
    public const STAGE_STUCK = 0;

    /** @var int Stage in settling on the surface of the water */
    public const STAGE_SETTLE = 1;

    /** @var int Stage in waiting for a fish */
    public const STAGE_WAIT = 2;

    /** @var int Stage in which a fish begins teasing the bait */
    public const STAGE_TEASES = 3;

    /** @var int Stage in which a fish bites the bait */
    public const STAGE_BITES = 4;

}
