<?php

/**
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author       PresentKim (debe3721@gmail.com)
 * @link         https://github.com/PresentKim
 * @license      https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\humanoid\listener;

use kim\present\humanoid\act\ClickHumanoidAct;
use kim\present\humanoid\act\InteractAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\command\DynamicEnums;
use kim\present\humanoid\event\PlayerClickHumanoidEvent;
use kim\present\humanoid\menu\HumanoidMenu;
use kim\present\utils\session\PlayerMap;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerEmoteEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\player\PlayerToggleSneakEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\Server;
use function array_filter;

class PlayerEventListener implements Listener{
    /** The permission to open the menu, the same as the one of `set` */
    private const MENU_PERMISSION = "humanoid.cmd.set";

    /**
     * The emote that each player played last, for `set emote` without an emote id. Emptied on quit.
     *
     * @var PlayerMap<string>|null
     */
    private static ?PlayerMap $lastEmotes = null;

    public function __construct(PluginBase $plugin, private readonly DynamicEnums $enums){
        self::$lastEmotes = new PlayerMap($plugin);
    }

    public static function getLastEmote(Player $player) : ?string{
        return self::$lastEmotes?->get($player);
    }

    public function onPlayerJoin(PlayerJoinEvent $event) : void{
        $this->enums->updateGeometries(Server::getInstance()->getOnlinePlayers());
    }

    /** @priority MONITOR */
    public function onPlayerEmote(PlayerEmoteEvent $event) : void{
        self::$lastEmotes?->set($event->getPlayer(), $event->getEmoteId());
        $this->enums->addEmote($event->getEmoteId());
    }

    /** Sneaking while waiting for a touch cancels the act */
    public function onPlayerToggleSneak(PlayerToggleSneakEvent $event) : void{
        if(!$event->isSneaking()){
            return;
        }
        PlayerAct::getAct($event->getPlayer())?->abort("act.cancel.sneak");
    }

    /** @priority LOW */
    public function onPlayerClickHumanoid(PlayerClickHumanoidEvent $event) : void{
        $player = $event->getPlayer();
        $act = PlayerAct::getAct($player);
        if($act instanceof ClickHumanoidAct){
            $act->onClickHumanoid($event);
        }elseif(
            $act === null &&
            !$event->isCancelled() &&
            $player->isSneaking() &&
            $player->getInventory()->getItemInHand()->isNull() &&
            $player->hasPermission(self::MENU_PERMISSION)
        ){
            $event->cancel();
            HumanoidMenu::open($player, $event->getHumanoid());
        }
    }

    /** @priority LOW */
    public function onPlayerInteract(PlayerInteractEvent $event) : void{
        $act = PlayerAct::getAct($event->getPlayer());
        if($act instanceof InteractAct){
            $act->onInteract($event);
        }
    }

    /** @priority LOW */
    public function onPlayerItemUse(PlayerItemUseEvent $event) : void{
        $act = PlayerAct::getAct($event->getPlayer());
        if($act instanceof InteractAct){
            $act->onInteractAir($event);
        }
    }

    public function onPlayerQuit(PlayerQuitEvent $event) : void{
        $player = $event->getPlayer();
        PlayerAct::cancelActOf($player);
        $this->enums->updateGeometries(array_filter(
            Server::getInstance()->getOnlinePlayers(),
            static fn(Player $online) : bool => $online !== $player
        ));
    }
}
