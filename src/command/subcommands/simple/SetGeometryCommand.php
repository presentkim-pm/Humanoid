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

namespace kim\present\humanoid\command\subcommands\simple;

use kim\present\humanoid\command\SimpleSubCommand;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\util\Translation;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use kim\present\humanoid\act\child\SetHumanoidGeometryAct;
use kim\present\humanoid\act\PlayerAct;
use function implode;

class SetGeometryCommand extends SimpleSubCommand{
    public function __construct(){
        parent::__construct("geometry");
    }

    public function onCommand(CommandSender $sender, array $args) : bool{
        if(!$sender instanceof Player){
            return self::requirePlayer($sender);
        }

        if(!isset($args[0]) || $args[0] === "*"){
            // Takes the geometry of the sender, with its data (a custom geometry is not known by the client)
            $skin = $sender->getSkin();
            PlayerAct::registerAct(new SetHumanoidGeometryAct($sender, $skin->getGeometryName(), $skin->getGeometryData()));
        }else{
            PlayerAct::registerAct(new SetHumanoidGeometryAct($sender, implode("_", $args)));
        }
        return true;
    }
}
