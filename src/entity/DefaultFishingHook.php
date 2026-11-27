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

use kim\present\system\fishing\event\FishingReelEvent;
use kim\present\system\fishing\event\result\FishingCancelEvent;
use kim\present\system\fishing\event\result\FishingFailureEvent;
use kim\present\system\fishing\event\result\FishingSuccessEvent;
use kim\present\system\fishing\event\stage\FishingStartBitesEvent;
use kim\present\system\fishing\event\stage\FishingStartTeasesEvent;
use kim\present\system\fishing\event\stage\FishingStartWaitEvent;
use kim\present\system\fishing\FishingSystem;
use kim\present\system\fishing\session\FishingSession;
use kim\present\utils\playsound\VanillaPlaySounds;
use pocketmine\block\Block;
use pocketmine\block\Water;
use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\item\ItemTypeIds;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\ActorEventPacket;
use pocketmine\network\mcpe\protocol\types\ActorEvent;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\world\particle\BubbleParticle;
use pocketmine\world\sound\Sound;

use function abs;
use function cos;
use function floor;
use function min;
use function sin;
use function mt_getrandmax;
use function mt_rand;

class DefaultFishingHook extends Entity implements FishingHook, NeverSavedWithChunkEntity{

    /** @var float The width of the fishing hook */
    private const HOOK_WIDTH = 0.25;

    /** @var float The maximum distance between the player and the hook */
    public const MAX_PLAYER_DISTANCE = 32.0;

    protected FishingSession $session;

    /** @var bool Whether the fishing hook is closed, This is used to prevent multiple close */
    protected bool $hookClosed = false;

    /** @var int The current stage of the fishing hook */
    protected int $stage = FishingHook::STAGE_SETTLE;

    /** @var int The current stage ticks */
    protected int $stageTicks = 0;

    /** @var int The maximum stage ticks */
    protected int $maxStageTicks = 200; // Settle stage max ticks is 10 seconds

    /** @var float|null The water surface y position, If null, it means the hook is not in the water */
    protected ?float $waterSurface = null;

    /**
     * @var bool Whether the water surface is cached.
     *           This is used to prevent unnecessary calculations.
     *           It is reset to false when the hook position changes and set to true when the value is calculated.
     */
    protected bool $waterSurfaceCache = false;

    /** @var int|null The cached block position hash for water surface calculation */
    protected ?int $cachedWaterBlockPos = null;

    /**
     * @var Vector3 Represents the fish's position as a Vector3 object.
     *              The `y` value of this vector is used to store the fish's current angle (in radians).
     *              This is an unconventional use of the `y` value, as it typically represents height in 3D space.
     */
    protected Vector3 $fishPos;

    /** @var float The initial distance of the fish, It used to calculate the fish's position */
    protected float $fishDistance;

    /** @var Sound|null The sound to play when the fish teases */
    protected ?Sound $teaseSound;

    /** @var Sound|null The sound to play when the fish bites */
    protected ?Sound $biteSound;

    /** @var Sound|null The sound to play when the catch is successful */
    protected ?Sound $successSound;

    /** @var Sound|null The sound to play when the catch is failed */
    protected ?Sound $failureSound;

    public function __construct(Player $player){
        parent::__construct(Location::fromObject($player->getEyePos(), $player->getWorld()));
        $this->setOwningEntity($player);
        $this->setMotion($player->getDirectionVector()->multiply(0.7));
        $this->fishPos = Vector3::zero();
        $this->teaseSound = VanillaPlaySounds::BUBBLE_UP()->setVolume(0.3);
        $this->biteSound = VanillaPlaySounds::SPLASH()->setVolume(0.3);
        $this->successSound = null;
        $this->failureSound = VanillaPlaySounds::FIZZ()->setVolume(0.3);
    }

    public static function getNetworkTypeId() : string{
        return EntityIds::FISHING_HOOK;
    }

    protected function getInitialSizeInfo() : EntitySizeInfo{
        return new EntitySizeInfo(
            self::HOOK_WIDTH,
            self::HOOK_WIDTH,
            self::HOOK_WIDTH / 2
        );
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
            $this->handleFishingCancel(FishingCancelEvent::CAUSE_BY_PLAYER);
            return false;
        }

        $hasUpdate = parent::onUpdate($currentTick);
        $pos = $this->getPosition();

        // Check if position changed to invalidate water surface cache
        $currentBlockPos = ((int) floor($pos->x)) | (((int) floor($pos->y)) << 16) | (((int) floor($pos->z)) << 32);
        if($this->cachedWaterBlockPos !== $currentBlockPos){
            $this->waterSurfaceCache = false;
            $this->cachedWaterBlockPos = $currentBlockPos;
        }

        if(
            $pos->distance($owner->getPosition()) > self::MAX_PLAYER_DISTANCE
            || $owner->getInventory()->getItemInHand()->getTypeId() !== ItemTypeIds::FISHING_ROD
        ){
            $this->handleFishingCancel(FishingCancelEvent::CAUSE_BY_PLAYER);
            return false;
        }

        try{
            $this->timings->startTiming();
            $this->stageTicks++;

            switch($this->stage){
                case FishingHook::STAGE_SETTLE:
                    if(abs($this->motion->y) >= 0.1){
                        // Reset for stuck check
                        $this->stageTicks = 0;
                        break;
                    }

                    if($this->isStageTicksExceeded()){
                        // Changes to stuck stage if barely motion for 10 seconds
                        $this->setStage(FishingHook::STAGE_STUCK);
                    }elseif(abs($this->getDistanceFromSurface()) < 0.1){
                        // Changes to wait stage if the hook is settled on the water surface
                        $this->setStage(FishingHook::STAGE_WAIT);
                    }
                    break;

                case FishingHook::STAGE_WAIT:
                    if($this->isStageTicksExceeded()){
                        $this->setStage(FishingHook::STAGE_TEASES);
                    }
                    break;

                case FishingHook::STAGE_TEASES:
                    if($this->isStageTicksExceeded()){
                        $this->setStage(FishingHook::STAGE_BITES);
                        break;
                    }

                    if($this->stageTicks % 2 === 0){
                        $progress = $this->stageTicks / $this->maxStageTicks;
                        $distance = (self::HOOK_WIDTH / 2) + $this->fishDistance * (1 - $progress);
                        $newAngle = $this->fishPos->y + (M_PI / 12) * ((mt_rand() / mt_getrandmax()) - 0.5);
                        $this->setFishPos(cos($newAngle) * $distance, sin($newAngle) * $distance, $newAngle);
                        $this->broadcastActorEvent(ActorEvent::FISH_HOOK_POSITION);
                    }

                    if($this->stageTicks % 10 == 0){
                        $this->sendSoundPacket($this->teaseSound, $this->getRealFishPos(-2));
                    }
                    break;

                case FishingHook::STAGE_BITES:
                    if($this->isStageTicksExceeded()){
                        $this->handleFishingFailure();
                        break;
                    }

                    // Apply hook bobbing motion and play bubble particle
                    if($this->stageTicks % 5 === 0){
                        $this->motion->y -= 0.04;
                        $this->getWorld()->addParticle($this->location, new BubbleParticle(), $this->getViewers());
                    }
                    break;
            }

            return $hasUpdate;
        }catch(\Throwable $e){
            $logger = FishingSystem::getInstance()->getLogger();
            $logger->error("Failed to update {$owner->getName()}'s fishing hook");
            $logger->logException($e);
            $this->handleFishingCancel(FishingCancelEvent::CAUSE_BY_HOOK_ERROR);
            return false;
        }finally{
            $this->timings->stopTiming();
        }
    }

    /** @override to make the entity float to the water surface */
    protected function tryChangeMovement() : void{
        $friction = 1 - $this->drag;
        $this->motion = $this->motion->multiply($friction);

        if($this->onGround && $this->getWaterSurface() === null){
            $this->motion = $this->motion->multiply(0.2);
        }

        $diffY = $this->getDistanceFromSurface();
        $this->motion->y += min($this->gravity, abs($diffY)) * ($diffY <=> 0);
    }

    /** @return FishingSession The fishing session */
    public function getSession() : FishingSession{
        return $this->session;
    }

    /** @internal Set the fishing session */
    public function setSession(FishingSession $session) : void{
        $this->session = $session;
    }

    /** @return bool Whether the fishing hook is closed */
    public function isHookClosed() : bool{
        return $this->hookClosed;
    }

    /** Close fishing hook */
    public function closeHook() : void{
        if($this->hookClosed){
            return;
        }

        $this->hookClosed = true;
        $this->session->onClose();
        if(!$this->isFlaggedForDespawn()){
            $this->flagForDespawn();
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
     * Returns the fish's real position based on the hook location.
     * The `dY` parameter can be used to adjust the fish's height.
     *
     * @param int|float $dY The height adjustment.
     *
     * @return Vector3 The fish's real position.
     */
    public function getRealFishPos(int|float $dY = 0) : Vector3{
        return new Vector3(
            $this->location->x + $this->fishPos->x,
            ($this->getWaterSurface() ?? $this->location->y) - $dY,
            $this->location->z + $this->fishPos->z
        );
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

    /** @return int Current stage ticks */
    public function getStageTicks() : int{
        return $this->stageTicks;
    }

    /** @param int $stageTicks Set the current stage ticks */
    public function setStageTicks(int $stageTicks) : void{
        $this->stageTicks = $stageTicks;
    }

    /** @return int Maximum stage ticks */
    public function getMaxStageTicks() : int{
        return $this->maxStageTicks;
    }

    /** @param int $maxStageTicks Set the maximum stage ticks */
    public function setMaxStageTicks(int $maxStageTicks) : void{
        $this->maxStageTicks = $maxStageTicks;
    }

    /** @return bool Whether the stage ticks exceeded the maximum stage ticks */
    protected function isStageTicksExceeded() : bool{
        return $this->stageTicks >= $this->maxStageTicks;
    }

    /** @return int Current stage */
    public function getStage() : int{
        return $this->stage;
    }

    /** @param int $stage Set the current stage */
    public function setStage(int $stage) : void{
        if($this->stage === $stage){
            return;
        }

        $config = FishingSystem::getInstance()->getFishingConfig();
        switch($stage){
            case FishingHook::STAGE_WAIT:
                $event = new FishingStartWaitEvent($this->session, $config->getWaitStageTick($this->session));
                $event->call();
                if($event->isCancelled()){
                    return;
                }
                $this->maxStageTicks = $event->getMaxStageTicks();
                break;

            case FishingHook::STAGE_TEASES:
                $event = new FishingStartTeasesEvent(
                    $this->session,
                    $config->getTeasesStageTick($this->session),
                    $config->getTeasesStageDistance($this->session)
                );
                $event->call();
                if($event->isCancelled()){
                    return;
                }
                $this->maxStageTicks = $event->getMaxStageTicks();
                $this->fishDistance = $event->getFishDistance();
                $this->fishPos->y = (mt_rand() / mt_getrandmax()) * 360;
                break;

            case FishingHook::STAGE_BITES:
                $event = new FishingStartBitesEvent($this->session, $config->getBitesStageTick($this->session));
                $event->call();
                if($event->isCancelled()){
                    return;
                }
                $this->maxStageTicks = $event->getMaxStageTicks();
                $this->setSize(new EntitySizeInfo(
                    self::HOOK_WIDTH,
                    self::HOOK_WIDTH,
                    self::HOOK_WIDTH * 1.5 // to make the hook sink when the fish bites
                ));

                $this->sendSoundPacket($this->biteSound, $this->getRealFishPos(-1));
                break;

            default:
                $this->maxStageTicks = PHP_INT_MAX;
                break;
        }

        $this->stage = $stage;
        $this->stageTicks = 0;
    }

    /** @return Sound|null The sound to play when the fish teases */
    public function getTeaseSound() : ?Sound{
        return $this->teaseSound;
    }

    /** @param Sound|null $teaseSound Set the sound to play when the fish teases */
    public function setTeaseSound(?Sound $teaseSound) : void{
        $this->teaseSound = $teaseSound;
    }

    /** @return Sound|null The sound to play when the fish bites */
    public function getBiteSound() : ?Sound{
        return $this->biteSound;
    }

    /** @param Sound|null $biteSound Set the sound to play when the fish bites */
    public function setBiteSound(?Sound $biteSound) : void{
        $this->biteSound = $biteSound;
    }

    /** @return Sound|null The sound to play when the catch is successful */
    public function getSuccessSound() : ?Sound{
        return $this->successSound;
    }

    /** @param Sound|null $successSound Set the sound to play when the catch is successful */
    public function setSuccessSound(?Sound $successSound) : void{
        $this->successSound = $successSound;
    }

    /** @return Sound|null The sound to play when the catch is failed */
    public function getFailureSound() : ?Sound{
        return $this->failureSound;
    }

    /** @param Sound|null $failureSound Set the sound to play when the catch is failed */
    public function setFailureSound(?Sound $failureSound) : void{
        $this->failureSound = $failureSound;
    }

    /** Call when the fishing is canceled */
    public function handleFishingCancel(int $cancelReason) : void{
        $event = new FishingCancelEvent($this->session, $cancelReason);
        $event->call();
        $this->closeHook();
    }

    /** Call when the fishing is failed */
    public function handleFishingFailure() : void{
        $event = new FishingFailureEvent(
            $this->session,
            FishingSystem::getInstance()->getFishingConfig()->isAutoRetryEnabled($this->session)
        );
        $event->call();
        $this->sendSoundPacket($this->failureSound, $this->location);

        if($event->isAutoRetryEnabled()){
            $this->setStage(FishingHook::STAGE_WAIT);
            $this->setSize($this->getInitialSizeInfo());
        }else{
            $this->closeHook();
        }
    }

    /** Call when the fishing is successful */
    public function handleFishingSuccess() : void{
        $event = new FishingSuccessEvent($this->session);
        $event->call();
        if($event->isCancelled()){
            return;
        }
        $this->sendSoundPacket($this->successSound, $this->location);

        $player = $this->session->getPlayer();
        if(!empty($event->getRewardItems())){
            $direction = $player->getPosition()->subtractVector($this->location);
            $distance = $direction->length();
            if($distance > 0.0){
                $motion = $direction->divide($distance);
                $motion->y += $direction->y / $distance; // Add y motion to make the item fly up
            }else{
                $motion = Vector3::zero();
            }

            $scheduler = FishingSystem::getInstance()->getScheduler();
            foreach($event->getRewardItems() as $item){
                $itemEntity = $this->getWorld()->dropItem($this->location, $item, $motion);
                if($itemEntity === null){ // the item is air or the drop was refused
                    continue;
                }
                $itemEntity->setPickupDelay(100);
                $scheduler->scheduleDelayedTask(
                    task: new ClosureTask(function() use ($itemEntity, $player) : void{
                        $itemEntity->setPickupDelay(0);
                        if(!$player->isClosed() && $player->isAlive()){
                            $itemEntity->onCollideWithPlayer($player);
                        }
                    }),
                    delay: 10
                );
            }
        }
        if($event->getDropXp() > 0){
            foreach($this->getWorld()->dropExperience($player->getPosition(), $event->getDropXp()) as $xpOrb){
                $xpOrb->setTargetPlayer($player);
            }
        }
        $this->closeHook();
    }

    /** Call when the player reel the fishing rod */
    public function handleReelLine() : void{
        $event = new FishingReelEvent($this->session);
        $event->call();
        if($event->isCancelled()){
            return;
        }

        if($this->stage === FishingHook::STAGE_BITES){
            $this->handleFishingSuccess();
        }else{
            $this->handleFishingCancel(FishingCancelEvent::CAUSE_BY_PLAYER);
        }
    }

    public function getWaterSurface() : ?float{
        if($this->waterSurfaceCache){
            return $this->waterSurface;
        }

        $waterBlock = $this->getCollidesWaterBlock();
        $this->waterSurfaceCache = true;
        if($waterBlock === null){ // if the hook is not in the water
            $this->waterSurface = null;
            return null;
        }

        // Find the water surface by checking the blocks above the hook
        // Optimize: Limit search to reasonable height (max 16 blocks)
        $maxSearchHeight = 16;
        for($y = 0; $y < $maxSearchHeight; $y++){
            $aboveBlock = $waterBlock->getSide(Facing::UP);
            if($aboveBlock instanceof Water){
                $waterBlock = $aboveBlock;
            }else{
                break;
            }
        }

        // Calculate the water surface based on the water block's decay
        $waterDecay = $waterBlock->isFalling() ? 0 : $waterBlock->getDecay();
        $waterHeight = 1 - ($waterDecay / $waterBlock::MAX_DECAY);
        $this->waterSurface = $waterBlock->getPosition()->y + $waterHeight;
        return $this->waterSurface;
    }

    protected function getCollidesWaterBlock() : ?Block{
        $bb = $this->boundingBox;
        $minX = (int) floor($bb->minX);
        $maxX = (int) floor($bb->maxX);
        $minY = (int) floor($bb->minY);
        $maxY = (int) floor($bb->maxY);
        $minZ = (int) floor($bb->minZ);
        $maxZ = (int) floor($bb->maxZ);

        /** @var Water|null $waterBlock */
        $world = $this->getWorld();
        for($y = $minY; $y <= $maxY; ++$y){ // find water block per y
            for($x = $minX; $x <= $maxX; ++$x){
                for($z = $minZ; $z <= $maxZ; ++$z){
                    $block = $world->getBlockAt($x, $y, $z);
                    if($block instanceof Water){
                        return $block; // Return immediately when water block is found
                    }
                }
            }
        }

        return null;
    }

    public function getDistanceFromSurface() : float{
        $waterSurface = $this->getWaterSurface();
        if($waterSurface === null){
            return PHP_INT_MIN;
        }
        $hookBodyY = $this->location->y + $this->getEyeHeight();
        return $waterSurface - $hookBodyY;
    }

    protected function broadcastActorEvent(int $eventId) : void{
        $pk = ActorEventPacket::create($this->getId(), $eventId, 0, null);
        foreach($this->getViewers() as $viewer){
            $viewer->getNetworkSession()->sendDataPacket($pk);
        }
    }

    protected function sendSoundPacket(?Sound $sound, ?Vector3 $vec, ?array $target = null) : void{
        if($sound !== null){
            $this->getWorld()->addSound($vec ?? $this->location, $sound, $target ?? $this->getViewers());
        }
    }

}
