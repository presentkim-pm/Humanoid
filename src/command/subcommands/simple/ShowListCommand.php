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
use kim\present\humanoid\command\subcommands\SetSubCommand;
use kim\present\humanoid\util\Utils;
use function ceil;
use function count;
use function max;
use function min;

class ShowListCommand extends SimpleSubCommand{
    public function __construct(){
        parent::__construct("list");
    }

    public function onCommand(CommandSender $sender, array $args) : bool{
        $list = [];
        foreach(SetSubCommand::getSubCommands() as $subCommand){
            $list[] = [$subCommand->getLabel(), $subCommand->getUsage()];
        }

        $perPage = 5;
        $maxPage = max(1, (int) ceil(count($list) / $perPage));
        $page = isset($args[0]) ? Utils::toInt($args[0], 1, static fn(int $i) : int => $i > 0 ? 1 : -1) ?? 1 : 1;
        $page = min($maxPage, $page);

        $sender->sendMessage(Plugin::$prefix . Translation::translate("command-humanoid-set-list@head", $page, $maxPage));
        for($i = ($page - 1) * $perPage; $i < $page * $perPage && $i < count($list); ++$i){
            $sender->sendMessage(Translation::translate("command-humanoid-set-list@item", ...$list[$i]));
        }
        return false;
    }
}
