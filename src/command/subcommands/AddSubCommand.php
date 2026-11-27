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

use kim\present\humanoid\act\child\AddHumanoidAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\command\PoolCommand;
use kim\present\humanoid\command\SubCommand;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\util\Translation;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use function implode;

class AddSubCommand extends SubCommand{
    public function __construct(PoolCommand $owner){
        parent::__construct($owner, "add");
    }

    public function onCommand(CommandSender $sender, array $args) : bool{
        if(!$sender instanceof Player){
            $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@in-game"));
            return true;
        }

        PlayerAct::registerAct(new AddHumanoidAct($sender, isset($args[0]) ? implode(" ", $args) : $sender->getNameTag()));
        $sender->sendMessage(Plugin::$prefix . $this->translate("success"));

        return true;
    }
}
