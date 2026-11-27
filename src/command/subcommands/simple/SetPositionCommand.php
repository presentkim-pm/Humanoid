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
use kim\present\humanoid\act\child\SetHumanoidPositionAct;
use kim\present\humanoid\act\PlayerAct;
use pocketmine\world\Position;
use function is_numeric;

class SetPositionCommand extends SimpleSubCommand{
    public function __construct(){
        parent::__construct("position");
    }

    public function onCommand(CommandSender $sender, array $args) : bool{
        if(!$sender instanceof Player){
            return self::requirePlayer($sender);
        }

        if(!isset($args[0]) || $args[0] === "*"){
            $position = $sender->getPosition();
        }elseif(!isset($args[1])){
            $player = $sender->getServer()->getPlayerByPrefix($args[0]);
            if($player === null){
                $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@invalid-player", $args[0]));
                return false;
            }
            $position = $player->getPosition();
        }elseif(isset($args[2])){
            for($i = 0; $i < 3; ++$i){
                if(!is_numeric($args[$i])){
                    $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@invalid", $args[$i]));
                    return false;
                }
            }

            if(isset($args[3])){
                $world = $sender->getServer()->getWorldManager()->getWorldByName($args[3]);
                if($world === null){
                    $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@invalid", $args[3]));
                    return false;
                }
            }else{
                $world = $sender->getWorld();
            }
            $position = new Position((float) $args[0], (float) $args[1], (float) $args[2], $world);
        }else{
            $this->sendUsage($sender);
            return false;
        }

        PlayerAct::registerAct(new SetHumanoidPositionAct($sender, $position));
        return true;
    }
}
