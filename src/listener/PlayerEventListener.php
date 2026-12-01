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
use kim\present\humanoid\event\PlayerClickHumanoidEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerEmoteEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;

class PlayerEventListener implements Listener{
    /**
     * The emote that each player played last, by the player's entity id, for `set emote` without an emote id
     *
     * @var array<int, string>
     */
    private static array $lastEmotes = [];

    public static function getLastEmote(Player $player) : ?string{
        return self::$lastEmotes[$player->getId()] ?? null;
    }

    /** @priority MONITOR */
    public function onPlayerEmote(PlayerEmoteEvent $event) : void{
        self::$lastEmotes[$event->getPlayer()->getId()] = $event->getEmoteId();
    }

    /** @priority LOW */
    public function onPlayerClickHumanoid(PlayerClickHumanoidEvent $event) : void{
        $act = PlayerAct::getAct($event->getPlayer());
        if($act instanceof ClickHumanoidAct){
            $act->onClickHumanoid($event);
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
        PlayerAct::cancelActOf($event->getPlayer());
        unset(self::$lastEmotes[$event->getPlayer()->getId()]);
    }
}
