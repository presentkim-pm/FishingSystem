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

#### `FishingSession`
- Represents a fishing session.
- Contains the player, fishing hook, and fishing rod item.

#### `FishingHook`
- Represents a fishing hook (does not necessarily have to be an entity)
- Contains fishing stage data and handlers related fishing.
- Can be used to create custom fishing hooks.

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

