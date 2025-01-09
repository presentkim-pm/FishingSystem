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

use kim\present\system\fishing\event\result\FishingCancelEvent;
use kim\present\system\fishing\event\result\FishingFailureEvent;
use kim\present\system\fishing\event\result\FishingSuccessEvent;
use kim\present\system\fishing\event\stage\FishingStartBitesEvent;
use kim\present\system\fishing\event\stage\FishingStartTeasesEvent;
use kim\present\system\fishing\event\stage\FishingStartWaitEvent;
use kim\present\system\fishing\FishingSystem;
use kim\present\system\fishing\session\FishingSession;
use pocketmine\block\Water;
use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\item\ItemTypeIds;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\NetworkBroadcastUtils;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\PlaySoundPacket;
use pocketmine\network\mcpe\protocol\types\ActorEvent;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\player\Player;
use pocketmine\world\particle\BubbleParticle;

use function abs;
use function cos;
use function lcg_value;
use function min;
use function sin;
use function time;

class FishingHook extends Entity{

    private const EYE_HEIGHT = 0.12; // to keep the hook body at the water surface
    private const BITES_HEIGHT = self::EYE_HEIGHT + 0.3; // to make the hook sink when the fish bites

    protected FishingSession $session;

    protected int $stage = FishingStage::STAGE_SETTLE;

    protected int $stageTicks = 0;
    protected int $stageMaxTicks = PHP_INT_MAX;

    protected int $waterSurface = -1;
    protected int $lastWaterSurfaceCheckedAt = 0;

    /**
     * Represents the fish's position as a Vector3 object.
     * The `y` value of this vector is used to store the fish's current angle (in radians).
     * This is an unconventional use of the `y` value, as it typically represents height in 3D space.
     *
     * @var Vector3
     */
    protected Vector3 $fishPos;

    /** @var float The initial distance of the fish */
    protected float $fishDistance;

    public function __construct(Player $player){
        parent::__construct(Location::fromObject($player->getEyePos(), $player->getWorld()));
        $this->setOwningEntity($player);
        $this->setMotion($player->getDirectionVector()->multiply(0.7));
        $this->fishPos = Vector3::zero();
    }

    public static function getNetworkTypeId() : string{
        return EntityIds::FISHING_HOOK;
    }

    protected function getInitialSizeInfo() : EntitySizeInfo{
        return new EntitySizeInfo(0.25, 0.25, self::EYE_HEIGHT);
    }

    protected function getInitialDragMultiplier() : float{
        return 0.08;
    }

    protected function getInitialGravity() : float{
        return 0.04;
    }

    protected function syncNetworkData(EntityMetadataCollection $properties) : void{
        parent::syncNetworkData($properties);
        $properties->setFloat(EntityMetadataProperties::FISH_X, $this->fishPos->x);
        $properties->setFloat(EntityMetadataProperties::FISH_Z, $this->fishPos->z);
        // HACK: Get the fish's angle from the `y` value
        $properties->setFloat(EntityMetadataProperties::FISH_ANGLE, $this->fishPos->y);
    }

    public function canSaveWithChunk() : bool{
        return false;
    }

    public function onUpdate(int $currentTick) : bool{
        if($this->isFlaggedForDespawn() || !$this->isAlive()){
            return false;
        }

        $owner = $this->getSession()->getPlayer();
        if($owner->isClosed() || !$owner->isAlive()){
            $this->onFishingCancel(FishingCancelEvent::CAUSE_BY_PLAYER);
            return false;
        }

        $hasUpdate = parent::onUpdate($currentTick);
        $pos = $this->getPosition();
        if(
            $pos->distance($owner->getPosition()) > 32
            || $owner->getInventory()->getItemInHand()->getTypeId() !== ItemTypeIds::FISHING_ROD
        ){
            $this->onFishingCancel(FishingCancelEvent::CAUSE_BY_PLAYER);
            return false;
        }

        try{
            $this->timings->startTiming();
            $this->stageTicks++;

            // Apply hook bobbing motion
            if($this->stageTicks % 20 === 0){
                $this->motion->y += FishingStage::BOBBING_MAP[$this->stage];
            }

            $hookBodyY = $this->getHookBodyY();
            switch($this->stage){
                case FishingStage::STAGE_SETTLE:
                    if(abs($this->motion->y) < 0.1){
                        if(abs($this->getWaterSurfaceY() - $hookBodyY) < 0.1){
                            // Changes to wait stage if the hook is settled on the water surface
                            $this->setStage(FishingStage::STAGE_WAIT);
                        }elseif($this->stageTicks > 200){
                            // Changes to stuck stage if barely motion for 10 seconds
                            $this->setStage(FishingStage::STAGE_STUCK);
                        }
                    }else{
                        // reset for stuck check
                        $this->stageTicks = 0;
                    }
                    break;

                case FishingStage::STAGE_WAIT:
                    if($this->stageTicks > $this->stageMaxTicks){
                        $this->setStage(FishingStage::STAGE_TEASES);
                    }
                    break;

                case FishingStage::STAGE_TEASES:
                    if($this->stageTicks > $this->stageMaxTicks){
                        $this->setStage(FishingStage::STAGE_BITES);
                        break;
                    }

                    $distance = $this->fishDistance * (1 - $this->stageTicks / $this->stageMaxTicks);
                    $newAngle = $this->fishPos->y + lcg_value() * 0.5 - 0.25;
                    $this->setFishPos(cos($newAngle) * $distance, sin($newAngle) * $distance, $newAngle);
                    $this->broadcastActorEvent(ActorEvent::FISH_HOOK_POSITION);

                    if($this->stageTicks % 15 == 0){
                        $this->playSound($this->fishPos->x, -2, $this->fishPos->z, "bubble.up", 0.05);
                    }
                    break;

                case FishingStage::STAGE_BITES:
                    if($this->stageTicks > $this->stageMaxTicks){
                        $this->onFishingFailure();
                        break;
                    }

                    $this->getWorld()->addParticle($this->location, new BubbleParticle(), $this->getViewers());
                    break;
            }
            $this->timings->stopTiming();

            return $hasUpdate;
        }catch(\Throwable $e){
            $logger = FishingSystem::getInstance()->getLogger();
            $logger->error("Failed to update {$owner->getName()}'s fishing hook");
            $logger->logException($e);
            $this->onFishingCancel(FishingCancelEvent::CAUSE_BY_HOOK_ERROR);
            return false;
        }
    }

    public function getSession() : FishingSession{
        return $this->session;
    }

    public function setSession(FishingSession $session) : void{
        $this->session = $session;
    }

    /** @override to make the entity float to the water surface */
    protected function tryChangeMovement() : void{
        $this->motion = $this->motion->multiply($this->onGround ? 0.3 : (1 - $this->drag));
        $diffY = $this->getWaterSurfaceY() - ($this->getHookBodyY());
        $this->motion->y += min($this->gravity, abs($diffY)) * ($diffY <=> 0);
    }

    /** @internal Call when the fishing is canceled */
    public function onFishingCancel(int $cancelReason) : void{
        $event = new FishingCancelEvent($this->session, $cancelReason);
        $event->call();
        $this->flagForDespawn();
        $this->session->onClose();
    }

    /** @internal Call when the fishing is failed */
    public function onFishingFailure() : void{
        $event = new FishingFailureEvent(
            $this->session,
            FishingSystem::getInstance()->getFishingConfig()->isAutoRetryEnabled($this->session)
        );
        $event->call();

        if($event->isAutoRetryEnabled()){
            $this->setStage(FishingStage::STAGE_WAIT);
            $this->setSize($this->getInitialSizeInfo());
        }else{
            $this->flagForDespawn();
            $this->session->onClose();
        }
    }

    /** @internal Call when the fishing is successful */
    public function onFishingSuccess() : void{
        $event = new FishingSuccessEvent($this->session);
        $event->call();
        $this->flagForDespawn();
        $this->session->onClose();
    }

    /** On player reel the fishing rod */
    public function onRealLine() : void{
        if($this->stage === FishingStage::STAGE_BITES){
            $this->onFishingSuccess();
        }else{
            $this->onFishingCancel(FishingCancelEvent::CAUSE_BY_PLAYER);
        }
    }

    /**
     * Returns the fish's position as a Vector3 object.
     * The `y` value of this vector represents the fish's current angle (in radians).
     *
     * @return Vector3 The fish's x,z position and angle (y).
     */
    public function getFishPos() : Vector3{
        return clone $this->fishPos;
    }

    /**
     * Sets the fish's position as a Vector3 object.
     * The `y` value of this vector represents the fish's current angle (in radians).
     *
     * @param float $fishX     The fish's x position.
     * @param float $fishZ     The fish's z position.
     * @param float $fishAngle The fish's angle (in radians).
     */
    protected function setFishPos(float $fishX, float $fishZ, float $fishAngle = 0.0) : void{
        $this->fishPos->x = $fishX;
        $this->fishPos->z = $fishZ;
        $this->fishPos->y = $fishAngle; // HACK: Store the fish's angle in the `y` value
        $this->networkPropertiesDirty = true;
    }

    public function getStageTicks() : int{
        return $this->stageTicks;
    }

    public function getStageMaxTicks() : int{
        return $this->stageMaxTicks;
    }

    public function getStage() : int{
        return $this->stage;
    }

    protected function setStage(int $stage) : void{
        if($this->stage === $stage){
            return;
        }

        $config = FishingSystem::getInstance()->getFishingConfig();
        switch($stage){
            case FishingStage::STAGE_WAIT:
                $event = new FishingStartWaitEvent($this->session, $config->getWaitStageTick($this->session));
                $event->call();
                $this->stageMaxTicks = $event->getMaxTicks();
                break;

            case FishingStage::STAGE_TEASES:
                $event = new FishingStartTeasesEvent(
                    $this->session,
                    $config->getTeasesStageTick($this->session),
                    $config->getTeasesStageDistance($this->session)
                );
                $event->call();
                $this->stageMaxTicks = $event->getMaxTicks();
                $this->fishDistance = $event->getFishDistance();
                $this->fishPos->y = lcg_value() * 360;
                break;

            case FishingStage::STAGE_BITES:
                $event = new FishingStartBitesEvent($this->session, $config->getBitesStageTick($this->session));
                $event->call();
                $this->stageMaxTicks = $event->getMaxTicks();
                $this->setSize(new EntitySizeInfo(0.25, 0.25, self::BITES_HEIGHT));
                $this->playSound($this->fishPos->x, -1, $this->fishPos->z, "bucket.fill_fish", 0.5);
                break;

            default:
                $this->stageMaxTicks = PHP_INT_MAX;
                break;
        }

        $this->stage = $stage;
        $this->stageTicks = 0;
    }

    protected function getWaterSurfaceY() : int{
        // Cache the water surface for 3 seconds
        if($this->waterSurface !== -1 && $this->lastWaterSurfaceCheckedAt > time() - 3){
            return $this->waterSurface;
        }

        $this->waterSurface = -1;
        $blockX = (int) $this->location->x;
        $blockY = (int) ($this->location->y - $this->getEyeHeight());
        $blockZ = (int) $this->location->z;

        $world = $this->getWorld();
        $minY = $blockY;
        $maxY = min($blockY + 32, $world->getMaxY());
        while($minY <= $maxY && $world->getBlockAt($blockX, $minY, $blockZ) instanceof Water){
            $minY++;
            $this->waterSurface = $minY;
        }
        return $this->waterSurface;
    }

    protected function getHookBodyY() : float{
        return $this->location->y + $this->getEyeHeight();
    }

    protected function broadcastActorEvent(int $eventId) : void{
        $pk = ActorEventPacket::create($this->getId(), $eventId, 0);
        foreach($this->getViewers() as $viewer){
            $viewer->getNetworkSession()->sendDataPacket($pk);
        }
    }

    protected function playSound(
        float $dX, float $dY, float $dZ,
        string $soundName, float $volume = 1.0, float $pitch = 1.0
    ) : void{
        $vec = $this->location->add($dX, $dY, $dZ);
        $pk = PlaySoundPacket::create($soundName, $vec->x, $vec->y, $vec->z, $volume, $pitch);
        NetworkBroadcastUtils::broadcastPackets($this->getViewers(), [$pk]);
    }

}
