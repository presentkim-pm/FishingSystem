# Changelog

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
