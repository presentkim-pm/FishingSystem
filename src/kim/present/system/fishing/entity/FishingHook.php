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

use kim\present\system\fishing\session\FishingSession;

interface FishingHook{

    /** @return FishingSession The fishing session */
    public function getSession() : FishingSession;

    /** @internal Set the fishing session */
    public function setSession(FishingSession $session) : void;

    /** @return bool Whether the fishing hook is closed */
    public function isHookClosed() : bool;

    /** Close fishing hook */
    public function closeHook() : void;

    /** @return int Current stage ticks */
    public function getStageTicks() : int;

    /** @param int $stageTicks Set the current stage ticks */
    public function setStageTicks(int $stageTicks) : void;

    /** @return int Maximum stage ticks */
    public function getMaxStageTicks() : int;

    /** @param int $maxStageTicks Set the maximum stage ticks */
    public function setMaxStageTicks(int $maxStageTicks) : void;

    /** @return int Current stage */
    public function getStage() : int;

    /** @param int $stage Set the current stage */
    public function setStage(int $stage) : void;


    /** Call when the fishing is canceled */
    public function handleFishingCancel(int $cancelReason) : void;

    /** Call when the fishing is failed */
    public function handleFishingFailure() : void;

    /** Call when the fishing is successful */
    public function handleFishingSuccess() : void;

    /** Call when the player reel the fishing rod */
    public function handleRealLine() : void;

}
