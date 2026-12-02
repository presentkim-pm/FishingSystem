# Changelog

## 2.2.0 (2026-12-02)

### ✨ Features
- The player is told what was caught on the action bar in their own language (English and Korean). Vanilla fish and
  junk names are translated by the client.
- Treasure catches (loot groups with `treasure: true`, by default the group named `treasure`) play a level-up sound and
  show happy villager particles around the hook.
- `feedback-sound` in `config.yml` turns the feedback sounds off for the whole server. Each player can set
  `/feedbacksound [on|off|volume <0~1>]` for themselves.
- `FishingLootTable::roll()` returns a `FishingLootResult` (items and whether they are treasure).

### 🔄 Changes
- Requires [presentkim/libmultilingual](https://github.com/presentkim-pm/libmultilingual) `^2.1` and
  [presentkim/play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) `^4.2` (bundled and shaded into the phar).

## 2.1.0 (2026-12-01)

### ✨ Features
- Fishing loot table configurable in `config.yml` (`loot-table`). One group is picked by weight, then one item of the
  group by weight, with a count range and an experience range. The default table follows the vanilla Bedrock fishing
  loot without enchanted treasure.
- `FishingLootTable`, `FishingLootGroup` and `FishingLootEntry` API, with `FishingSystem::getLootTable()` and
  `setLootTable()`.

### 🔄 Changes
- New installs give the default loot on success. Config files written before `2.1.0` have no `loot-table` section and
  keep giving nothing until it is added.

## 2.0.0 (2026-11-27)

The Poggit plugin version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/fishingsystem/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit. The `play-sound-utils` virion is replaced by the
  `presentkim/play-sound-utils` `^4.0` Composer library, bundled into the phar at build time.
- The PHP sources moved from `src/kim/present/system/fishing/` to `src/` (the namespace is unchanged;
  `plugin.yml` has `src-namespace-prefix`).

### 🔄 Changes
- `ActorEventPacket::create()` is called with the new `firePosition` argument of BedrockProtocol 64.
- `composer.json` added; PHPUnit tests and GitHub Actions CI added.

### 🐛 Fixes
- Dropping the reward items no longer fails when the hook is exactly at the player's position (division by zero), or
  when the world refuses to drop an item.
- The fish position no longer does arithmetic on `null` when the hook is not in water.
- The update timings are always stopped, even when the hook update throws.
