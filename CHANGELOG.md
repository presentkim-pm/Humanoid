# Changelog

## 2.1.0 (2026-12-01)

### Added
- `set look [range | off]` : the humanoid turns its head to each player within the range (default 8 blocks).
  Each player sees it looking at themselves, and the saved rotation does not change.
- `set emote [emote id | off] [interval seconds]` : the humanoid plays an emote repeatedly (default every 10 seconds).
  Without an emote id, the emote you played last is used.
- `/humanoid list [page]` shows the humanoids of the loaded worlds, and `/humanoid tp <id>` teleports to one of them.
  New permissions `humanoid.cmd.list` and `humanoid.cmd.tp` (OP).
- Plugin API : `entity\Humanoid::setLookRange()`, `getLookRange()`, `setEmote()`, `getEmoteId()`,
  `getEmoteInterval()` and `emote()`. The look range and the emote are saved with the entity.

### Note
- The `lang.yml` made by an older version does not have the new messages, so they are shown in English until it is
  edited or deleted (to be made again).

## 2.0.0 (2026-11-27)

The Poggit plugin version for PocketMine-MP API 3 / 4 is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/Humanoid/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Distributed as a phar from GitHub Releases instead of Poggit / AppVeyor.
- The **GeometryAPI** soft dependency is removed (it does not exist for this API). The geometry data is no longer looked
  up by name: `set geometry` takes the geometry data of your own skin, and `set geometry <name>` keeps the humanoid's
  geometry data if it defines that geometry (a geometry built in the client needs no data).
- Items of `set item` / `set armor` are given by name (`diamond_sword`, `minecraft:diamond_sword`), as numeric item ids
  and metadata no longer exist.
- The entity is built on [humanoid-trait](https://github.com/presentkim-pm/humanoid-trait) `^2.0`, which is bundled
  into the phar.
- Plugin API:
  - `entity\Humanoid::getSkin()` / `setSkin()` use `pocketmine\entity\Skin`; the protocol skin is derived from it.
  - `HumanoidInventory` is a `SimpleInventory`: `getHolder()`, `sendSlot()`, `sendArmors($target)` and the item
    classification by class name are gone, and the setters return `void`. `HumanoidInventory::getSlotOf($item)` tells
    the slot of an item.
  - `Humanoid::spawn()` creates a humanoid; the entity is registered in `EntityFactory` with the save names
    `Humanoid` and `PresentKim:humanoid`, as before.
  - `PlayerClickHumanoidEvent` has no `$handlerList`; it is called from the entity's `attack()` (left click) and
    `onInteract()` (right click) instead of from the raw inventory transaction packet.
  - `InteractAct` has a second method, `onInteractAir(PlayerItemUseEvent)`, because touching the air is a separate event
    since API 5. `PlayerAct::cancelActOf($player)` is new.
  - `Humanoid::getCommand()` / `setCommand()` are removed (use `Server::getCommandMap()`), and `PoolCommand` is a
    `Command` that implements `PluginOwned`.
  - `Translation` has `load(array)` and `loadFromContents()`; the file based loaders are removed.

### ✨ Features
- Humanoids keep their skin id and geometry data, their sneaking pose and their scale across restarts
  (the skin id and geometry data are new in the saved data; the skin, the inventory, sneaking and scale saved by 1.x are
  read, its items being upgraded by the server).
- The `lang.yml` created on the first run follows the language of the server (`eng` or `kor`).

### 🐛 Fixes
- Pasting a copied humanoid on a block put it inside the block; it is placed on top of the block, like `add`.
- `set rotation` truncated the yaw and pitch to whole degrees.
- `set list <page>` accepted a page after the last one.
- A player's pending act was kept after they left the server.
- Enabling the plugin twice added the `set` data names twice.

### 🔧 Changes
- Item arguments and players are looked up with the API 5 functions (`StringToItemParser`, `getPlayerByPrefix`).
- The armors and the held item are sent with each viewer's own type converter.
- `composer.json` added; `plugin.yml` has `src-namespace-prefix`.

### 🧪 Tests
- PHPUnit tests: class loading, the saved data of the skin and the inventory (including the saved data of 1.x), the
  utilities, the translation, and the language files.
