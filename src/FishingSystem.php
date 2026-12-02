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

use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use kim\present\system\fishing\config\DefaultFishingConfig;
use kim\present\system\fishing\config\FishingConfig;
use kim\present\system\fishing\entity\DefaultFishingHook;
use kim\present\system\fishing\entity\FishingHook;
use kim\present\system\fishing\event\FishingCastEvent;
use kim\present\system\fishing\event\result\FishingSuccessEvent;
use kim\present\system\fishing\feedback\ItemNames;
use kim\present\system\fishing\loot\FishingLootResult;
use kim\present\system\fishing\loot\FishingLootTable;
use kim\present\system\fishing\session\FishingSession;
use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\VanillaPlaySounds;
use pocketmine\entity\Entity;
use pocketmine\event\EventPriority;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\item\FishingRod;
use pocketmine\item\Item;
use pocketmine\network\mcpe\protocol\TextPacket;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\SingletonTrait;
use pocketmine\world\particle\HappyVillagerParticle;

final class FishingSystem extends PluginBase{
    use SingletonTrait;
    use MultilingualPluginTrait;

    private FishingConfig $fishingConfig;

    /** Whether the feedback sounds are played at all, each player can still turn them off */
    private bool $feedbackSound = true;

    /** @var \WeakMap<FishingSuccessEvent, FishingLootResult> The loot table rolls of the success events */
    private \WeakMap $lootRolls;

    private ?FishingLootTable $lootTable = null;

    /** @var FishingSession[] */
    private array $fishingSessions = [];

    protected function onLoad() : void{
        self::setInstance($this);

        $this->lootRolls = new \WeakMap();
        $config = $this->getConfig();
        $this->feedbackSound = (bool) $config->get("feedback-sound", true);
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
        FeedbackPreferences::registerCommand($this);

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

                $roll = $this->lootTable->roll();
                $this->lootRolls[$event] = $roll;
                $event->setRewardItems($roll->items);
                $event->setDropXp($this->lootTable->rollXp());
            },
            priority: EventPriority::LOWEST,
            plugin: $this
        );

        // Run last, to tell the player what was caught after other plugins finished changing the rewards
        /** @noinspection PhpUnhandledExceptionInspection */
        $this->getServer()->getPluginManager()->registerEvent(
            event: FishingSuccessEvent::class,
            handler: function(FishingSuccessEvent $event) : void{
                $items = $event->getRewardItems();
                $roll = $this->lootRolls[$event] ?? null;
                // The treasure feedback is only for the rewards of the loot table that nobody replaced
                $treasure = $roll !== null && $roll->treasure && $roll->items === $items;
                $this->announceCatch($event, $items, $treasure);
            },
            priority: EventPriority::MONITOR,
            plugin: $this
        );
    }

    /**
     * Tells the player what was caught on the action bar in the language of the player,
     * and plays a different sound with particles when it is a treasure.
     *
     * @param Item[] $items
     */
    private function announceCatch(FishingSuccessEvent $event, array $items, bool $treasure) : void{
        $player = $event->getPlayer();
        $items = array_values(array_filter($items, static fn(Item $item) : bool => !$item->isNull()));
        if(count($items) > 0 && $player->isConnected()){
            $this->sendCatchMessage($player, $items, $treasure);
        }

        if(!$treasure){
            return;
        }

        $hook = $event->getFishingHook();
        $location = $hook instanceof Entity ? $hook->getLocation() : $player->getLocation();
        $world = $location->getWorld();
        for($i = 0; $i < 8; ++$i){
            $world->addParticle(
                $location->add((mt_rand(-10, 10)) / 20, mt_rand(0, 10) / 20, (mt_rand(-10, 10)) / 20),
                new HappyVillagerParticle(),
                $world->getViewersForPosition($location)
            );
        }
        if($this->feedbackSound){
            VanillaPlaySounds::LEVELUP()->setVolume(0.6)->setRespectFeedbackPreferences()->send($player);
        }
    }

    /** @param Item[] $items non-empty list */
    private function sendCatchMessage(Player $player, array $items, bool $treasure) : void{
        $key = $treasure ? "fishing.caught.treasure" : "fishing.caught";
        $item = $items[0];
        $clientKey = count($items) === 1 ? ItemNames::getClientKey($item) : null;
        if($clientKey !== null){
            // The client translates the name of the item into its own game language
            $message = $this->translate($item->getCount() > 1 ? $key . ".count" : $key, ["%s", $item->getCount()], $player);
            $player->getNetworkSession()->sendDataPacket(TextPacket::jukeboxPopup($message, [$clientKey]));
            return;
        }

        $names = [];
        foreach($items as $each){
            $names[] = $each->getName() . ($each->getCount() > 1 ? " x" . $each->getCount() : "");
        }
        $player->sendActionBarMessage($this->translate($key, [implode(", ", $names)], $player));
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
