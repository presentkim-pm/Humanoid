# Changelog

## 3.1.1 (2026-12-05)

### 🐛 Fixes
- The plugin enables on PocketMine-MP 5.51.3: `plugin.yml` no longer nests the sub command permissions under `children`
  (they are added to `humanoid.cmd` when the command is made).

## 3.1.0 (2026-12-02)

### ✨ Features
- Removing a humanoid (`/humanoid remove`, and the remove button of the menu) opens a dangerous confirm form first
  ([closure-form-utils](https://github.com/presentkim-pm/closure-form-utils) 2.1): a warning sound when it opens and a dispose
  sound when the humanoid is removed. Touching another humanoid while the form is open, or cancelling the form, keeps the act.
- The menu that opens when you touch a humanoid while sneaking is a grid of buttons with icons, with the bundled resource pack
  (`resources/pack`, not required). The pack wraps the vanilla `long_form` (it is not redefined) and only reacts to a long,
  invisible marker at the start of the title, so other form packs keep working and a client without the pack sees the
  ordinary button list.
- `/humanoid help` lists the subcommands (and the data names of `set`) with their usage and description, the geometry and
  emote parameters have display names, and the Korean messages for the syntax error and the help are included
  ([libcommand](https://github.com/presentkim-pm/libcommand) 3.2). `command.yml` has a `help` entry (alias `h`) for new
  files; an existing `command.yml` works without it.
- `/feedbacksound [on|off|volume <0~1>]` lets each player turn the feedback sounds off or lower them
  ([play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) 4.2).
- The first time a player places a humanoid, an action bar hint tells how to open the menu (shown once per player).

### 🔄 Changes
- Requires libcommand `^3.2`, play-sound-utils `^4.2`, closure-form-utils `^2.1` and the new dependency
  [resourcepack-register](https://github.com/presentkim-pm/resourcepack-register) `^2.2` (it sends the UI pack).

## 3.0.0 (2026-12-01)

### ⚠️ Breaking changes
- The command framework is replaced by [libcommand](https://github.com/presentkim-pm/libcommand) `^3.1`.
  The command (`/humanoid`, alias `/hm`), the subcommands, their aliases and the permissions (`humanoid.cmd.*`) are the
  same, but the arguments of `set` are typed now, so the client completes and checks them:
  - The `*` placeholder is gone. Leave the argument out for the default (`set rotation` for your own rotation,
    `set skin`, `set cape`, `set geometry`, `set position`, `set emote`), or use `~` for the item in your hand.
  - `set rotation`, `set scale`, `set look`, `set emote` and `set position` check their numbers, players and worlds
    before the act starts, and an invalid value shows the usage of that data.
  - `set geometry` takes one word, `set scale` takes an integer of `10` or more, and a player name is the exact
    name or the beginning of the name of an online player.
- Messages follow the language of each player (libmultilingual, `eng` and `kor` in `resources/locale`).
  The old `lang.yml` of the data folder is **not read any more**: it is renamed to `lang.yml.old` on the first start
  and a warning is logged once. The names and the aliases of the commands moved to the new `command.yml`
  (created on the first start), the messages cannot be customized in the data folder.
- Removed from the plugin API: `command\PoolCommand`, `SubCommand`, `SimpleSubCommand`, `SetSubCommand` (and its static
  `addSubCommand()` for other plugins), `util\Translation` and `util\Utils`.
- New dependencies: `presentkim/libcommand`, `presentkim/libmultilingual`, `presentkim/play-sound-utils` and
  `presentkim/closure-form-utils`.

### ✨ Features
- Autocompletion of `/humanoid` in the client: subcommands, the data names of `set`, items, players, worlds and
  coordinates. The geometry names of the online players' skins and the emotes that the players played are completed too.
  The description of the command is translated per player.
- A hint repeats on the action bar while you wait to touch a block or a humanoid, in your language.
- Sneak to cancel the act. An act that is not finished in `act-timeout` seconds (default `60`) is cancelled.
- Feedback : a confirm sound and a sparkle on the humanoid when it is selected and changed, and an error sound when an
  act is cancelled or fails (`play-sound-utils`).
- Touch a humanoid while sneaking with an empty hand (and the `humanoid.cmd.set` permission) to open a menu with the
  `set` actions that need no input.
- `config.yml` with `feedback-sound` and `act-timeout`.

### 🐛 Fixes
- The messages after `copy` and after pasting were swapped.

### 📝 Documentation
- README : the commands, the configuration, and how to update from 2.x.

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
