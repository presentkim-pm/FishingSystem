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
use pocketmine\event\Cancellable;
use pocketmine\event\CancellableTrait;
use pocketmine\item\Item;

final class FishingSuccessEvent extends FishingEvent implements Cancellable{
    use CancellableTrait;

    /**
     * @param FishingSession $fishingSession
     * @param Item[]         $rewardItems
     * @param int            $dropXp
     */
    public function __construct(
        FishingSession $fishingSession,
        private array $rewardItems = [],
        private int $dropXp = 0
    ){
        parent::__construct($fishingSession);
    }

    /**
     * Get the items that the player will receive as a reward
     *
     * Reward items will be automatically picked up by the player unless the player dies or leaves the server.
     *
     * @return Item[]
     */
    public function getRewardItems() : array{
        return $this->rewardItems;
    }

    /**
     * Set the items that the player will receive as a reward
     *
     * Reward items will be automatically picked up by the player unless the player dies or leaves the server.
     *
     * @param Item[] $rewardItems
     */
    public function setRewardItems(array $rewardItems) : void{
        $this->rewardItems = $rewardItems;
    }

    /**
     * Get the amount of xp that the player will receive as a reward
     *
     *  Reward xp will be automatically added to player unless the player dies or leaves the server.
     *
     * @return int
     */
    public function getDropXp() : int{
        return $this->dropXp;
    }

    /**
     * Set the amount of xp that the player will receive as a reward
     *
     *  Reward xp will be automatically added to player unless the player dies or leaves the server.
     *
     * @param int $dropXp
     */
    public function setDropXp(int $dropXp) : void{
        $this->dropXp = $dropXp;
    }

}
