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

namespace kim\present\system\fishing\session;

use kim\present\system\fishing\entity\FishingHook;
use kim\present\system\fishing\event\result\FishingCancelEvent;
use kim\present\system\fishing\FishingSystem;
use pocketmine\item\FishingRod;
use pocketmine\player\Player;

final class FishingSession{

    private bool $closed = false;

    /** @var array<string, mixed> */
    private array $data = [];

    public function __construct(
        private readonly Player $player,
        private readonly FishingHook $fishingHook,
        private readonly FishingRod $fishingRod
    ){}

    /** @return Player The player who is fishing */
    public function getPlayer() : Player{
        return $this->player;
    }

    /** @return FishingHook The fishing hook entity that the player is using */
    public function getFishingHook() : FishingHook{
        return $this->fishingHook;
    }

    /**
     * This item is a copy created at the time the session was created,
     * so it should only be used to check tag information such as enchantments.
     *
     * @return FishingRod The fishing rod item that the player is using
     */
    public function getFishingRod() : FishingRod{
        return clone $this->fishingRod;
    }

    /** @return bool Whether the session is closed */
    public function isClosed() : bool{
        return $this->closed;
    }

    /**
     * @param string $key   The data key
     * @param mixed  $value The data value
     */
    public function setData(string $key, mixed $value) : void{
        $this->data[$key] = $value;
    }

    /**
     * @param string     $key     The data key
     * @param mixed|null $default The default value if the key does not exist
     *
     * @return mixed|null The stored value or the default value
     */
    public function getData(string $key, mixed $default = null) : mixed{
        if(!array_key_exists($key, $this->data)){
            return $default;
        }

        return $this->data[$key];
    }

    /** @return bool Whether the given key exists in the session data */
    public function hasData(string $key) : bool{
        return array_key_exists($key, $this->data);
    }

    /** @param string $key The data key to remove */
    public function unsetData(string $key) : void{
        unset($this->data[$key]);
    }

    /** @internal Close the fishing session */
    public function onClose() : void{
        if($this->closed){
            return;
        }

        $this->closed = true;
        if(!$this->fishingHook->isHookClosed()){
            $this->fishingHook->handleFishingCancel(FishingCancelEvent::CAUSE_BY_SESSION_CLOSE);
        }
        FishingSystem::getInstance()->closeSession($this->player);
    }

}
