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
    public const int STAGE_STUCK = 0;

    /** @var int Stage in settling on the surface of the water */
    public const int STAGE_SETTLE = 1;

    /** @var int Stage in waiting for a fish */
    public const int STAGE_WAIT = 2;

    /** @var int Stage in which a fish begins teasing the bait */
    public const int STAGE_TEASES = 3;

    /** @var int Stage in which a fish bites the bait */
    public const int STAGE_BITES = 4;

    /**
     * @var array<int, float> The map of the bobbing value of the hook by stage
     * @internal The key is the stage, and the value is the bobbing value
     */
    public const array BOBBING_MAP = [
        self::STAGE_STUCK => 0,
        self::STAGE_SETTLE => 0,
        self::STAGE_WAIT => -0.02,
        self::STAGE_TEASES => -0.02,
        self::STAGE_BITES => -0.08
    ];

}
