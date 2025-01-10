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

namespace kim\present\system\fishing;

use kim\present\system\fishing\config\DefaultFishingConfig;
use kim\present\system\fishing\config\FishingConfig;
use kim\present\system\fishing\entity\DefaultFishingHook;
use kim\present\system\fishing\entity\FishingHook;
use kim\present\system\fishing\session\FishingSession;
use pocketmine\event\EventPriority;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\FishingRod;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\SingletonTrait;

final class FishingSystem extends PluginBase{
    use SingletonTrait;

    private FishingConfig $fishingConfig;

    /** @var FishingSession[] */
    private array $fishingSessions = [];

    protected function onLoad() : void{
        self::setInstance($this);

        $config = $this->getConfig();
        $this->fishingConfig = new DefaultFishingConfig(
            (int) $config->get("stages.wait.tick.min", 100),
            (int) $config->get("stages.wait.tick.max", 600),
            (int) $config->get("stages.teases.tick.min", 40),
            (int) $config->get("stages.teases.tick.max", 100),
            (float) $config->get("stages.teases.distance.min", 2.0),
            (float) $config->get("stages.teases.distance.max", 5.0),
            (int) $config->get("stages.bites.tick.min", 40),
            (int) $config->get("stages.bites.tick.max", 80),
            (bool) $config->get("stages.bites.enable-auto-retry", true),
            (bool) $config->get("enable-rod-damage", true)
        );
    }

    protected function onEnable() : void{
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->getServer()->getPluginManager()->registerEvent(
            event: PlayerItemUseEvent::class,
            handler: function(PlayerItemUseEvent $event) : void{
                $item = $event->getItem();
                if(!($item instanceof FishingRod)){
                    return;
                }

                $player = $event->getPlayer();
                if($this->hasSession($player)){
                    if($player->hasFiniteResources() && $this->fishingConfig->isRodDamageEnabled()){
                        $item->applyDamage(1);
                        $player->getInventory()->setItemInHand($item);
                    }

                    $this->getSession($player)->getFishingHook()->handleRealLine();
                }else{
                    $fishingHook = new DefaultFishingHook($player);
                    $fishingHook->spawnToAll();

                    $this->createSession($player, $fishingHook, $item);
                }
                $event->cancel();
            },
            priority: EventPriority::HIGHEST,
            plugin: $this
        );
    }

    public function getFishingConfig() : FishingConfig{
        return $this->fishingConfig;
    }

    public function setFishingConfig(FishingConfig $fishingConfig) : void{
        $this->fishingConfig = $fishingConfig;
    }

    public function getSession(Player $player) : ?FishingSession{
        return $this->fishingSessions[$player->getId()] ?? null;
    }

    public function hasSession(Player $player) : bool{
        return isset($this->fishingSessions[$player->getId()]);
    }

    /** @internal Create the fishing session */
    public function createSession(Player $player, FishingHook $fishingHook, FishingRod $fishingRod) : FishingSession{
        $playerId = $player->getId();
        if(isset($this->fishingSessions[$playerId])){
            $this->fishingSessions[$playerId]->onClose();
        }

        $newSession = new FishingSession($player, $fishingHook, $fishingRod);
        $fishingHook->setSession($newSession);
        return $this->fishingSessions[$playerId] = $newSession;
    }

    /** @internal Close the fishing session */
    public function closeSession(Player $player) : bool{
        $playerId = $player->getId();
        if(!isset($this->fishingSessions[$playerId])){
            return false;
        }

        $this->fishingSessions[$playerId]->onClose();
        unset($this->fishingSessions[$playerId]);
        return true;
    }

}
