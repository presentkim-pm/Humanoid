<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <h3>Humanoid</h3>
  <p align="center">
    Add humanoid (player-looking) entities to your Minecraft Bedrock world, and edit them in game.

[Contact to me][author-discord] · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

### Overview

- **What it does**
  - Adds a humanoid entity : a fixed, invulnerable entity that looks like a player, with a skin, a name tag,
    a held item, armors, a scale and a sneaking pose.
  - A humanoid can turn its head to the nearby players and play an emote repeatedly.
  - Humanoids are saved with the world and are created and edited with the `/humanoid` command, by touching them.
- **How it works**
  - `/humanoid add` and `/humanoid set <data name>` register an *act* for you, and the act is done by your next
    click : touching a block (or the air) to place a humanoid, or touching a humanoid to change it.
  - While you wait to touch, a hint repeats on the action bar. Sneak (or `/humanoid cancel`, or wait for the
    timeout) to drop the act. A confirm sound and a sparkle tell you that a humanoid was selected and changed,
    and an error sound tells you that it was cancelled or failed.
  - The commands are completed by the client (names, data names, items, players, worlds, coordinates), and every
    message is in the language of each player (English and Korean).
- **Built on**
  - [humanoid-trait](https://github.com/presentkim-pm/humanoid-trait), which makes a plain entity look like a player.
  - [libcommand](https://github.com/presentkim-pm/libcommand) (commands and autocompletion),
    [libmultilingual](https://github.com/presentkim-pm/libmultilingual) (messages per player language),
    [play-sound-utils](https://github.com/presentkim-pm/play-sound-utils) (feedback sounds) and
    [closure-form-utils](https://github.com/presentkim-pm/closure-form-utils) (the confirm form) and
    [resourcepack-register](https://github.com/presentkim-pm/resourcepack-register) (the UI resource pack of the menu).

---

### Installation & Requirements

- **Server**
  - [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` or higher (`plugin.yml` `api: [5.51.0]`),
    which uses BedrockProtocol 64 (Bedrock `1.26.60`).
  - PHP `8.4` or higher.
- **Installation**
  - Download `Humanoid.phar` from [GitHub Releases][releases-url] and place it into your server's `plugins` directory.
  - Restart the server; the plugin will load automatically according to `plugin.yml`.
- **Old versions**
  - The versions for PocketMine-MP API 3 / 4 are kept on the
    [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/Humanoid/tree/legacy/pmmp-5.44) branch.
  - The GeometryAPI soft dependency is not supported any more, see [Geometry](#geometry).
- **Development**
  - `composer install` then `composer test` runs the PHPUnit tests.

---

### Commands

Main command : `/humanoid <add | set | remove | copy | cancel | list | tp | help>` (alias `/hm`)

Type `/humanoid ` in the chat and the client completes every subcommand and argument.

| subcommand | arguments            | description                                    |
|------------|----------------------|------------------------------------------------|
| `add`      | `[name]`             | Add a humanoid (the name defaults to yours)    |
| `set`      | `<data name> [data]` | Change a data of a humanoid                    |
| `remove`   |                      | Remove a humanoid, after a confirmation form   |
| `copy`     |                      | Copy a humanoid, then touch to paste it        |
| `cancel`   |                      | Cancel the act                                 |
| `list`     | `[page]`             | Show the humanoids of the loaded worlds        |
| `tp`       | `<id>`               | Teleport to a humanoid, by the id of `list`    |
| `help`     |                      | List the subcommands you can use, with usage and description |

`add` and `copy` place the humanoid where you touch : on the touched block, or at your position when you touch the air.
`set`, `remove` and `copy` ask you to touch (punch or interact with) the humanoid.
The ids of `list` are the entity ids, so they change when the server restarts.

#### `<data name>` list

ex) `/humanoid set list 2`

| name       | arguments                                         | description                                    |
|------------|---------------------------------------------------|------------------------------------------------|
| `list`     | `[page]`                                          | Show the data name list                        |
| `name`     | `[name]`                                          | Change the name                                |
| `rotation` | `<yaw> <pitch>`                                   | Change the yaw and pitch (default: your rotation) |
| `item`     | `[item name]`                                     | Change the held item (default: your item)      |
| `armor`    | `[item name]`                                     | Wear an armor, or take it off if it is worn    |
| `skin`     | `[player name]`                                   | Change the skin (default: your skin)           |
| `cape`     | `[player name]`                                   | Change the cape (default: your cape)           |
| `geometry` | `[geometry name]`                                 | Change the geometry (default: your geometry)   |
| `sneak`    |                                                   | Toggle sneaking                                |
| `position` | `<x> <y> <z> [world]` or `<player name>`          | Move (default: your position, `~` works)       |
| `scale`    | `<percent>`                                       | Change the scale (`10` or more)                |
| `look`     | `[range]` or `off`                                | Look at the players in the range (default `8`) |
| `emote`    | `[emote id \| off] [interval seconds]`            | Play an emote repeatedly (default every `10`s) |

Items are given by name, like `diamond_sword` or `minecraft:diamond_sword`, or `~` for the item in your hand.
Leave an argument out to use its default (the `*` of the older versions is not needed any more).
The geometry names that the online players' skins use, and the emotes that the players played, are completed.

#### Menu

Touch a humanoid while sneaking with an empty hand and the `humanoid.cmd.set` permission, and a menu opens: take your
skin, cape, geometry, rotation or position, toggle sneaking and looking, copy or remove it. Removing a humanoid (the
command or the menu button) opens a confirm form first: a warning sound when it opens, a dispose sound when it is removed.

With the resource pack of the plugin (`resources/pack`, sent to every player, not required) the menu is a grid of buttons
with icons. The title of the form starts with an invisible marker (formatting codes only) and the pack wraps the vanilla
`long_form` instead of redefining it, so other form packs keep working, and a client without the pack sees an ordinary
button list. The first time you place a humanoid, the action bar tells how to open this menu (once per player).
Every plugin that uses play-sound-utils registers `/feedbacksound [on|off|volume <0~1>]`, so a player can turn the sounds off.

#### Look and emote

- `set look` makes the humanoid turn its head to each player within the range. Every player sees it looking at
  themselves, and its own rotation (`set rotation`) does not change. `set look off` stops it.
- `set emote` without an emote id takes the emote you played last, so play the emote first and then run the command.
  An emote id is the uuid of the emote. `set emote off` stops it.

#### Geometry

GeometryAPI is not supported any more, so the geometry data is not looked up by name :

- `set geometry` (or `set geometry *`) takes the geometry name **and the geometry data** from your own skin,
  so a custom model works.
- `set geometry <name>` keeps the humanoid's geometry data if it defines that geometry, and uses no data otherwise,
  which works for the geometries built in the client, like `geometry.humanoid.custom` and `geometry.humanoid.customSlim`.

---

### Permissions

| permission            | default | description          |
|-----------------------|---------|----------------------|
| `humanoid.cmd`        | OP      | main command         |
| `humanoid.cmd.add`    | OP      | `add` subcommand     |
| `humanoid.cmd.set`    | OP      | `set` subcommand     |
| `humanoid.cmd.remove` | OP      | `remove` subcommand  |
| `humanoid.cmd.copy`   | OP      | `copy` subcommand    |
| `humanoid.cmd.cancel` | OP      | `cancel` subcommand  |
| `humanoid.cmd.list`   | OP      | `list` subcommand    |
| `humanoid.cmd.tp`     | OP      | `tp` subcommand      |

---

### Configuration

`plugin_data/Humanoid/config.yml`

| key              | default | description                                                                   |
|------------------|---------|-------------------------------------------------------------------------------|
| `feedback-sound` | `true`  | Play the confirm and error sounds                                             |
| `act-timeout`    | `60`    | Seconds to wait for the touch after a command, then the act is cancelled (`0`: forever) |

`plugin_data/Humanoid/command.yml` is created on the first start and holds the names, the aliases and the default
permission of `/humanoid`, its subcommands and the data names of `set`. Edit it to rename or add an alias (for example
a Korean alias), and delete it to get the defaults again.

The messages are in the plugin and follow the language of each player (`eng` and `kor`, English for the others).

#### Updating from 2.x

- `lang.yml` is not read any more : on the first start it is renamed to `lang.yml.old` and a warning is logged once.
  Names and aliases of the commands moved to `command.yml`, and the messages follow the player's language.
- See the changelog for the changes of the arguments.

---

### For developers

```php
use kim\present\humanoid\entity\Humanoid;
use kim\present\humanoid\event\PlayerClickHumanoidEvent;

// spawn a humanoid with the skin of a player
$humanoid = Humanoid::spawn($player->getLocation(), $player->getSkin(), "Guide");
$humanoid->getInventory()->setHeldItem(VanillaItems::DIAMOND_SWORD());
$humanoid->setScale(1.5);
$humanoid->setLookRange(8.0); // look at the players within 8 blocks
$humanoid->setEmote("<emote uuid>", 200); // play an emote every 200 ticks

// PlayerClickHumanoidEvent is called when a player punches or interacts with a humanoid
public function onClick(PlayerClickHumanoidEvent $event) : void{
    if($event->getAction() === PlayerClickHumanoidEvent::RIGHT_CLICK){
        $event->getPlayer()->sendMessage("Hello, I am " . $event->getHumanoid()->getNameTag());
    }
}
```

---

[author-discord]: https://discordapp.com/users/345772340279508993

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/Humanoid?display_name=tag&style=for-the-badge&label=VERSION

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/Humanoid.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/Humanoid.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/Humanoid/stargazers

[releases-url]: https://github.com/presentkim-pm/Humanoid/releases

[issues-url]: https://github.com/presentkim-pm/Humanoid/issues

[license-url]: https://github.com/presentkim-pm/Humanoid/blob/main/LICENSE
