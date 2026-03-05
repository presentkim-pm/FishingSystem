<div align="center">
  <h1>FishingSystem</h1>
  <img src="assets/icon.png" alt="Logo" width="80" height="80">
  <h3 align="center">
    Provides a basic fishing system, adding a fishing hook entity and fishing events without handling results.
  </h3>
</div>


-----

## Features

Provides the base mechanism for fishing, including events for stage progression and results.
Supports basic fishing configurations for plugin users.
Also provides API for other plugins to hook into the fishing system.

-----

## Developer API

### Classes and Interfaces

#### `FishingSystem`
- Provides the main API for the fishing system.
- Allow plugins create or get, close the fishing session.
- Allow plugins to overrides the default fishing configuration.
  - @see `FishingSession`
  - @see `FishingHook`
  - @see `FishingConfig`

#### `FishingSession`
- Represents a fishing session.
- Contains the player, fishing hook, and fishing rod item.
  - @see `FishingHook`
  - @see `FishingSystem`

#### `FishingHook`
- Represents a fishing hook (does not necessarily have to be an entity)
- Contains fishing stage data and handlers related fishing.
- Can be used to create custom fishing hooks.

#### `DefaultFishingConfig`
- Basic implementation of `FishingConfig`.
- Uses only configuration values (no enchantments) for all stage timings and distances.

#### `LureFishingConfig`
- Alternative implementation of `FishingConfig` that applies the Lure enchantment to the wait stage.
- Reduces wait-stage duration based on the Lure level on the fishing rod.
- Can be used as a drop-in replacement for `DefaultFishingConfig`.

#### `FishingStage`
> Actually it's just integer constants, but written separately for developers

Basic stages flow diagram:
```mermaid
stateDiagram-v2
    state FishingStage {
        direction TB

        [*] --> STAGE_SETTLE
        STAGE_SETTLE --> STAGE_WAIT : Staying on water surface
        STAGE_SETTLE --> STAGE_STUCK : Staying on other blocks
        STAGE_WAIT --> STAGE_TEASES : Time over
        STAGE_TEASES --> STAGE_BITES : Time over

        state IF_AUTO_RETRY <<choice>>
        state IF_PLAYER_RESPONSE <<choice>>
        STAGE_BITES --> IF_PLAYER_RESPONSE : Time over
        IF_PLAYER_RESPONSE --> SUCCESS : Player uses fishing rod
        IF_PLAYER_RESPONSE --> IF_AUTO_RETRY : Time over

        IF_AUTO_RETRY --> STAGE_WAIT : if auto_retry
        IF_AUTO_RETRY --> FAILURE : if not auto_retry
    }
```
- If the player uses the fishing rod at a time not declared in the diagram above, it will be 'CANCEL'
- IF the player was disconnected or died, it will be 'CANCEL'

### Events

- `FishingCastEvent`
  - Fired when a player tries to cast a fishing rod and before the session is created.
  - `Cancellable`
  - Properties:
    - `Player getPlayer()`
    - `FishingRod getFishingRod()`
    - `void setFishingRod(FishingRod $fishingRod)`

- `FishingReelEvent`
  - Fired when a player reels the fishing rod while fishing.
  - `Cancellable`
  - Extends `FishingEvent`

- `FishingSuccessEvent`
  - Fired when fishing is successful.
  - `Cancellable`
  - Allows customizing reward items and xp.

- `FishingFailureEvent`
  - Fired when fishing fails (fish escapes).

- `FishingCancelEvent`
  - Fired when fishing is cancelled due to player action, hook error, or session close.

### Example: Listen to fishing success

```php
use kim\present\system\fishing\event\result\FishingSuccessEvent;
use pocketmine\event\Listener;

final class FishingListener implements Listener{

    /** @handleCancelled false */
    public function onFishingSuccess(FishingSuccessEvent $event) : void{
        $player = $event->getPlayer();

        // Override default rewards
        $event->setRewardItems([]);
        $event->setDropXp(10);

        $player->sendMessage("You caught something special!");
    }
}
```

### Example: Use LureFishingConfig

```php
use kim\present\system\fishing\FishingSystem;
use kim\present\system\fishing\config\LureFishingConfig;

// This example assumes the default values from resources/config.yml
FishingSystem::getInstance()->setFishingConfig(
    new LureFishingConfig(
        waitStageTickMin: 100,
        waitStageTickMax: 600,
        teasesStageTickMin: 40,
        teasesStageTickMax: 100,
        teasesStageDistanceMin: 2.0,
        teasesStageDistanceMax: 5.0,
        bitesStageTickMin: 40,
        bitesStageTickMax: 80,
        autoRetryEnabled: true,
        rodDamageEnabled: true
    )
);
```

