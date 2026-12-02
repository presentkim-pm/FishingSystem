<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/fishingsystem/main/assets/icon.png" alt="Logo" width="80" height="80">
  <h3>FishingSystem</h3>
  <p align="center">
    Provides a basic fishing system, adding a fishing hook entity and fishing events without handling results.

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>

-----

## Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`),
    which uses BedrockProtocol 64 (Bedrock `1.26.60`).
  - PHP `8.4` or higher.
- **Installation**
  - Download `FishingSystem.phar` from [GitHub Releases][releases-url] and place it into your server's `plugins` directory.
  - [`presentkim/play-sound-utils`](https://packagist.org/packages/presentkim/play-sound-utils) is bundled into the phar.
- **Old versions**
  - The version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) `5.x` (with the Poggit virion)
    is kept on the [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/fishingsystem/tree/legacy/pmmp-5.44) branch.
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

-----

## Features

Provides the base mechanism for fishing, including events for stage progression and results.
Supports basic fishing configurations for plugin users, including a configurable loot table.
Also provides API for other plugins to hook into the fishing system.

-----

## Configuration

Configuration file: `config.yml` (generated in `plugin_data/FishingSystem/` on first run)

| Path | Type | Description |
|------|------|-------------|
| `stages.wait.tick.min` | int | Minimum ticks for wait stage |
| `stages.wait.tick.max` | int | Maximum ticks for wait stage |
| `stages.teases.tick.min` | int | Minimum ticks for teases stage |
| `stages.teases.tick.max` | int | Maximum ticks for teases stage |
| `stages.teases.distance.min` | float | Minimum fish distance (blocks) in teases stage |
| `stages.teases.distance.max` | float | Maximum fish distance (blocks) in teases stage |
| `stages.bites.tick.min` | int | Minimum ticks for bites stage |
| `stages.bites.tick.max` | int | Maximum ticks for bites stage |
| `stages.bites.enable-auto-retry` | bool | If true, return to wait stage on miss; if false, cancel fishing |
| `enable-rod-damage` | bool | Whether to damage the fishing rod on reel |
| `feedback-sound` | bool | Whether to play feedback sounds such as the treasure catch sound |
| `loot-table.enabled` | bool | Whether to give the loot table below on success |
| `loot-table.xp.min` | int | Minimum experience dropped on success |
| `loot-table.xp.max` | int | Maximum experience dropped on success |
| `loot-table.groups.<name>.weight` | int | Chance of the group, relative to the other groups |
| `loot-table.groups.<name>.treasure` | bool | Whether catches of the group are treasure (default true for the group named `treasure`) |
| `loot-table.groups.<name>.entries` | list | Items of the group: `item`, `weight` (default 1), `count` (number or `{min, max}`, default 1) |

Default values are defined in `resources/config.yml`.

### Loot table

On success, one group is picked by its weight, then one entry of that group by its weight.
The default table follows the vanilla Bedrock fishing loot (fish 85%, junk 10%, treasure 5%), without enchanted treasure.
`item` takes the same names as the `/give` command. Invalid groups and entries are skipped with a warning on load.

```yaml
loot-table:
  enabled: true
  xp:
    min: 1
    max: 6
  groups:
    fish:
      weight: 85
      entries:
        - { item: cod, weight: 60 }
        - { item: salmon, weight: 25, count: { min: 1, max: 2 } }
```

- Config files written before `2.1.0` have no `loot-table` section, so they keep giving nothing until you add it.
- Plugins that set the rewards in `FishingSuccessEvent` still override the loot table.

### Catch feedback

When a fish is caught, the player is told what was caught on the action bar, in the language of the player
(English and Korean, `resources/locale`; add a language with `resources/locale/<code>.ini`). Vanilla fish and junk
names are translated by the client into its game language; other items use their server name.
Catches from a treasure group also play a level-up sound and show happy villager particles around the hook.
The sound follows the per-player setting of `/feedbacksound [on|off|volume <0~1>]`, which is shared with the other
plugins that use play-sound-utils.

-----

## Developer API

### Classes and Interfaces

#### `FishingSystem`

Main API for the fishing system. Use `FishingSystem::getInstance()` to access.

| Method | Description |
|--------|-------------|
| `getSession(Player $player): ?FishingSession` | Get session by player |
| `getSessionByXuid(int $xuid): ?FishingSession` | Get session by player XUID |
| `hasSession(Player $player): bool` | Check if player has active session |
| `hasSessionByXuid(int $xuid): bool` | Check if XUID has active session |
| `createSession(Player $player, FishingHook $fishingHook, FishingRod $fishingRod): FishingSession` | Create new session (replaces existing) |
| `closeSession(Player $player): bool` | Close session and return success |
| `getSessions(): FishingSession[]` | All active sessions indexed by XUID |
| `getFishingConfig(): FishingConfig` | Current fishing config |
| `setFishingConfig(FishingConfig $config): void` | Override fishing config |
| `getLootTable(): ?FishingLootTable` | Current loot table, null when disabled |
| `setLootTable(?FishingLootTable $lootTable): void` | Override loot table, null to give nothing |

@see `FishingSession`, `FishingHook`, `FishingConfig`

#### `FishingSession`

Represents a fishing session. Contains the player, fishing hook, and fishing rod item.

| Method | Description |
|--------|-------------|
| `getPlayer(): Player` | The player who is fishing |
| `getFishingHook(): FishingHook` | The fishing hook entity |
| `getFishingRod(): FishingRod` | Clone of rod at cast time (use for enchantment checks) |
| `isClosed(): bool` | Whether the session is closed |
| `setData(string $key, mixed $value): void` | Store custom plugin data |
| `getData(string $key, mixed $default = null): mixed` | Get stored data |
| `hasData(string $key): bool` | Check if key exists |
| `unsetData(string $key): void` | Remove stored data |

@see `FishingHook`, `FishingSystem`

#### `FishingHook`

Interface for fishing hooks. Constants for stages are defined here.

| Constant | Value | Description |
|----------|-------|-------------|
| `STAGE_STUCK` | 0 | Hook stuck on non-water block |
| `STAGE_SETTLE` | 1 | Settling on water surface |
| `STAGE_WAIT` | 2 | Waiting for fish |
| `STAGE_TEASES` | 3 | Fish teasing the bait |
| `STAGE_BITES` | 4 | Fish biting (player must reel) |

Can be used to create custom fishing hooks. Default implementation: `DefaultFishingHook`.

#### `DefaultFishingHook`

Entity implementation of `FishingHook`. Constant `MAX_PLAYER_DISTANCE` (32.0) defines max player–hook distance.

#### `DefaultFishingConfig`

Basic implementation of `FishingConfig`. Uses only configuration values (no enchantments) for all stage timings and distances.

#### `LureFishingConfig`

Alternative implementation of `FishingConfig` that applies the Lure enchantment to the wait stage.
Reduces wait-stage duration based on the Lure level on the fishing rod (100 ticks ≈ 5 seconds per level).
Can be used as a drop-in replacement for `DefaultFishingConfig`.

#### `FishingLootTable`

Loot given on success, loaded from the `loot-table` section of `config.yml`.
Made of `FishingLootGroup`s, each holding `FishingLootEntry`s (an item, its weight and count range).

| Method | Description |
|--------|-------------|
| `rollItems(): Item[]` | Pick one item from the table |
| `roll(): FishingLootResult` | Pick one item and tell whether it came from a treasure group |
| `rollXp(): int` | Pick the experience amount |
| `fromArray(array $data, Logger $logger): FishingLootTable` | Parse a `loot-table` config section |

#### Stage flow diagram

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

- If the player uses the fishing rod at a time not declared in the diagram above, it will be `CANCEL`.
- If the player was disconnected or died, it will be `CANCEL`.

### Events

#### `FishingCastEvent`

Fired when a player tries to cast a fishing rod, before the session is created.

- **Cancellable**: Yes
- **Properties**:
  - `getPlayer(): Player`
  - `getFishingRod(): FishingRod`
  - `setFishingRod(FishingRod $fishingRod): void`

#### `FishingReelEvent`

Fired when a player reels the fishing rod while fishing.

- **Cancellable**: Yes
- **Extends**: `FishingEvent` (provides `getFishingSession()`, `getPlayer()`, `getFishingHook()`, `getFishingRod()`)

#### `FishingSuccessEvent`

Fired when fishing is successful.

- **Cancellable**: Yes
- **Properties**:
  - `getRewardItems(): Item[]`
  - `setRewardItems(Item[] $items): void`
  - `getDropXp(): int`
  - `setDropXp(int $xp): void`
- Reward items and XP are automatically given to the player unless they die or leave.
- The loot table fills the rewards at `LOWEST` priority, so listeners at any other priority can override them.

#### `FishingFailureEvent`

Fired when fishing fails (fish escapes; player missed the bite window).

- **Cancellable**: No
- **Properties**:
  - `isAutoRetryEnabled(): bool` — Whether auto-retry is configured
  - `setAutoRetry(bool $enabled): void` — Override auto-retry for this failure (e.g. force retry or cancel)

#### `FishingCancelEvent`

Fired when fishing is cancelled (player action, hook error, or session close).

- **Cancellable**: No
- **Properties**:
  - `getReason(): int` — One of the cause constants below
- **Cause constants**:
  - `CAUSE_BY_PLAYER` (0) — Player cancelled (e.g. moved, switched item)
  - `CAUSE_BY_HOOK_ERROR` (1) — Hook error (e.g. out of range)
  - `CAUSE_BY_SESSION_CLOSE` (2) — Session closed programmatically

#### Stage events (`FishingStartStageEvent` and subclasses)

Fired when each stage begins. All extend `FishingEvent` and are **Cancellable**.

| Event | When |
|-------|------|
| `FishingStartWaitEvent` | Wait stage starts |
| `FishingStartTeasesEvent` | Teases stage starts |
| `FishingStartBitesEvent` | Bites stage starts |

**Properties** (from `FishingStartStageEvent`):
- `getMaxStageTicks(): int`
- `setMaxStageTicks(int $ticks): void`

Use `setMaxStageTicks()` to customize stage duration per session (e.g. for mini-games).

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

Register the listener in your plugin's `onEnable()`.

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

### Example: Customize bites stage duration (e.g. mini-game)

```php
use kim\present\system\fishing\event\stage\FishingStartBitesEvent;
use pocketmine\event\Listener;

final class FishingMiniGameListener implements Listener{

    public function onStartBites(FishingStartBitesEvent $event) : void{
        // Set bites stage to 3 seconds
        $event->setMaxStageTicks(60); // 60 ticks = 3 seconds
    }
}
```

-----

## License

No license file is included in this repository.

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/fishingsystem?display_name=tag&style=for-the-badge&label=VERSION

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/fishingsystem.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/fishingsystem/stargazers

[releases-url]: https://github.com/presentkim-pm/fishingsystem/releases

[issues-url]: https://github.com/presentkim-pm/fishingsystem/issues
