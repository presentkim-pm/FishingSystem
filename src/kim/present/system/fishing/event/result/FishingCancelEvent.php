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

namespace kim\present\system\fishing\event\result;

use kim\present\system\fishing\event\FishingEvent;
use kim\present\system\fishing\session\FishingSession;

final class FishingCancelEvent extends FishingEvent{

    public const int CAUSE_BY_PLAYER = 0;
    public const int CAUSE_BY_HOOK_ERROR = 1;
    public const int CAUSE_BY_SESSIOM_CLOSE = 2;

    public function __construct(
        FishingSession $session,
        private readonly int $reason
    ){
        parent::__construct($session);
    }

    public function getReason() : int{
        return $this->reason;
    }

}
