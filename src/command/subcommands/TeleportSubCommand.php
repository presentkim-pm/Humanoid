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

namespace kim\present\humanoid\command\subcommands;

use kim\present\humanoid\command\PoolCommand;
use kim\present\humanoid\command\SubCommand;
use kim\present\humanoid\entity\Humanoid;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\util\Translation;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/** Teleports the sender to a humanoid, by the id that `list` shows */
class TeleportSubCommand extends SubCommand{
    public function __construct(PoolCommand $owner){
        parent::__construct($owner, "tp");
    }

    public function onCommand(CommandSender $sender, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@in-game"));
            return true;
        }
        if(!isset($args[0])){
            return false;
        }

        $humanoid = is_numeric($args[0]) ? Plugin::getInstance()->getServer()->getWorldManager()->findEntity((int) $args[0]) : null;
        if(!$humanoid instanceof Humanoid){
            $sender->sendMessage(Plugin::$prefix . $this->translate("failure", $args[0]));
            return true;
        }

        $sender->teleport($humanoid->getLocation());
        $sender->sendMessage(Plugin::$prefix . $this->translate("success", $humanoid->getNameTag()));
        return true;
    }
}
