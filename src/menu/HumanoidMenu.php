<?php

/*
 *
 *  ____  _             _         _____
 * | __ )| |_   _  __ _(_)_ __   |_   _|__  __ _ _ __ ___
 * |  _ \| | | | |/ _` | | '_ \    | |/ _ \/ _` | '_ ` _ \
 * | |_) | | |_| | (_| | | | | |   | |  __/ (_| | | | | | |
 * |____/|_|\__,_|\__, |_|_| |_|   |_|\___|\__,_|_| |_| |_|
 *                |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  Blugin team
 * @link    https://github.com/Blugin
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 */
declare(strict_types=1);

namespace kim\present\humanoid\menu;

use kim\present\humanoid\act\child\CopyHumanoidAct;
use kim\present\humanoid\act\child\RemoveHumanoidAct;
use kim\present\humanoid\act\child\SetHumanoidCapeAct;
use kim\present\humanoid\act\child\SetHumanoidGeometryAct;
use kim\present\humanoid\act\child\SetHumanoidLookAct;
use kim\present\humanoid\act\child\SetHumanoidPositionAct;
use kim\present\humanoid\act\child\SetHumanoidRotationAct;
use kim\present\humanoid\act\child\SetHumanoidSkinAct;
use kim\present\humanoid\act\child\ToggleHumanoidSneakAct;
use kim\present\humanoid\act\ClickHumanoidAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\entity\Humanoid as HumanoidEntity;
use kim\present\humanoid\event\PlayerClickHumanoidEvent;
use kim\present\humanoid\Humanoid as Plugin;
use pocketmine\player\Player;

/**
 * The menu of the `set` actions that need no input, for the humanoid that the player touched.
 * Every button runs the same act as the command, on that humanoid right away.
 */
final class HumanoidMenu{
    /** The textures of the resource pack of the plugin (resources/pack), by the id of the button text */
    public const ICONS = [
        "menu.skin" => "textures/humanoid/menu_skin",
        "menu.cape" => "textures/humanoid/menu_cape",
        "menu.geometry" => "textures/humanoid/menu_geometry",
        "menu.rotation" => "textures/humanoid/menu_rotation",
        "menu.position" => "textures/humanoid/menu_position",
        "menu.sneak" => "textures/humanoid/menu_sneak",
        "menu.look.on" => "textures/humanoid/menu_look",
        "menu.look.off" => "textures/humanoid/menu_look",
        "menu.copy" => "textures/humanoid/menu_copy",
        "menu.remove" => "textures/humanoid/menu_remove"
    ];

    private function __construct(){}

    public static function open(Player $player, HumanoidEntity $humanoid) : void{
        $plugin = Plugin::getInstance();
        $text = static fn(string $id, array $params = []) : string => $plugin->translate($id, $params, $player);

        // An icon grid with the resource pack of the plugin, a plain button list without it
        $form = new IconSelectForm($text("menu.title", [$humanoid->getNameTag()]), $text("menu.content"));
        $add = static function(string $id, PlayerAct&ClickHumanoidAct $act) use ($humanoid, $text, $form) : void{
            $form->addButton($text($id), self::ICONS[$id], static function() use ($act, $humanoid) : void{
                if(!$humanoid->isClosed() && $act->getPlayer()->isConnected()){
                    $act->onClickHumanoid(new PlayerClickHumanoidEvent($act->getPlayer(), $humanoid));
                }
            });
        };

        $skin = $player->getSkin();
        $add("menu.skin", new SetHumanoidSkinAct($player, $skin));
        $add("menu.cape", new SetHumanoidCapeAct($player, $skin));
        $add("menu.geometry", new SetHumanoidGeometryAct($player, $skin->getGeometryName(), $skin->getGeometryData()));
        $add("menu.rotation", new SetHumanoidRotationAct($player));
        $add("menu.position", new SetHumanoidPositionAct($player, $player->getPosition()));
        $add("menu.sneak", new ToggleHumanoidSneakAct($player));
        $add(
            $humanoid->getLookRange() > 0 ? "menu.look.off" : "menu.look.on",
            new SetHumanoidLookAct($player, $humanoid->getLookRange() > 0 ? 0.0 : HumanoidEntity::DEFAULT_LOOK_RANGE)
        );
        $add("menu.copy", new CopyHumanoidAct($player));
        $add("menu.remove", new RemoveHumanoidAct($player));

        $plugin->getFeedback()->open($player);
        $player->sendForm($form);
    }
}
