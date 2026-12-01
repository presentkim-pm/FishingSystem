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
use kim\present\system\fishing\event\FishingCastEvent;
use kim\present\system\fishing\event\result\FishingSuccessEvent;
use kim\present\system\fishing\loot\FishingLootTable;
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

    private ?FishingLootTable $lootTable = null;

    /** @var FishingSession[] */
    private array $fishingSessions = [];

    protected function onLoad() : void{
        self::setInstance($this);

        $config = $this->getConfig();
        $this->fishingConfig = new DefaultFishingConfig(
            (int) $config->getNested("stages.wait.tick.min", 100),
            (int) $config->getNested("stages.wait.tick.max", 600),
            (int) $config->getNested("stages.teases.tick.min", 40),
            (int) $config->getNested("stages.teases.tick.max", 100),
            (float) $config->getNested("stages.teases.distance.min", 2.0),
            (float) $config->getNested("stages.teases.distance.max", 5.0),
            (int) $config->getNested("stages.bites.tick.min", 40),
            (int) $config->getNested("stages.bites.tick.max", 80),
            (bool) $config->getNested("stages.bites.enable-auto-retry", true),
            (bool) $config->getNested("enable-rod-damage", true)
        );

        // Configs written before 2.1.0 have no loot-table section, keep giving nothing for them
        if((bool) $config->getNested("loot-table.enabled", false)){
            $this->lootTable = FishingLootTable::fromArray(
                (array) $config->getNested("loot-table", []),
                $this->getLogger()
            );
        }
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

                    $this->getSession($player)->getFishingHook()->handleReelLine();
                }else{
                    $castEvent = new FishingCastEvent($player, $item);
                    $castEvent->call();
                    if($castEvent->isCancelled()){
                        $event->cancel();
                        return;
                    }

                    $fishingRod = $castEvent->getFishingRod();
                    $fishingHook = new DefaultFishingHook($player);
                    $fishingHook->spawnToAll();

                    $this->createSession($player, $fishingHook, $fishingRod);
                }
                $event->cancel();
            },
            priority: EventPriority::HIGHEST,
            plugin: $this
        );

        // Run first, so other plugins can still override the rewards
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->getServer()->getPluginManager()->registerEvent(
            event: FishingSuccessEvent::class,
            handler: function(FishingSuccessEvent $event) : void{
                if($this->lootTable === null){
                    return;
                }

                $event->setRewardItems($this->lootTable->rollItems());
                $event->setDropXp($this->lootTable->rollXp());
            },
            priority: EventPriority::LOWEST,
            plugin: $this
        );
    }

    public function getFishingConfig() : FishingConfig{
        return $this->fishingConfig;
    }

    public function setFishingConfig(FishingConfig $fishingConfig) : void{
        $this->fishingConfig = $fishingConfig;
    }

    /** The loot table given on fishing success, null when disabled */
    public function getLootTable() : ?FishingLootTable{
        return $this->lootTable;
    }

    /** Replace the loot table given on fishing success, null to give nothing */
    public function setLootTable(?FishingLootTable $lootTable) : void{
        $this->lootTable = $lootTable;
    }

    public function getSession(Player $player) : ?FishingSession{
        return $this->getSessionByXuid((int) $player->getXuid());
    }

    public function getSessionByXuid(int $xuid) : ?FishingSession{
        return $this->fishingSessions[$xuid] ?? null;
    }

    public function hasSession(Player $player) : bool{
        return $this->hasSessionByXuid((int) $player->getXuid());
    }

    public function hasSessionByXuid(int $xuid) : bool{
        return isset($this->fishingSessions[$xuid]);
    }

    public function createSession(Player $player, FishingHook $fishingHook, FishingRod $fishingRod) : FishingSession{
        $xuid = (int) $player->getXuid();
        if(isset($this->fishingSessions[$xuid])){
            $this->fishingSessions[$xuid]->onClose();
        }

        $newSession = new FishingSession($player, $fishingHook, $fishingRod);
        $fishingHook->setSession($newSession);
        return $this->fishingSessions[$xuid] = $newSession;
    }

    /** Close the fishing session of player */
    public function closeSession(Player $player) : bool{
        $xuid = (int) $player->getXuid();
        if(!isset($this->fishingSessions[$xuid])){
            return false;
        }

        $this->fishingSessions[$xuid]->onClose();
        unset($this->fishingSessions[$xuid]);
        return true;
    }

    /**
     * @return FishingSession[] All active fishing sessions indexed by xuid
     */
    public function getSessions() : array{
        return $this->fishingSessions;
    }

}
