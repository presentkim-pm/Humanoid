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
use kim\present\humanoid\command\SimpleSubCommand;
use kim\present\humanoid\command\subcommands\simple\SetArmorCommand;
use kim\present\humanoid\command\subcommands\simple\SetCapeCommand;
use kim\present\humanoid\command\subcommands\simple\SetEmoteCommand;
use kim\present\humanoid\command\subcommands\simple\SetGeometryCommand;
use kim\present\humanoid\command\subcommands\simple\SetItemCommand;
use kim\present\humanoid\command\subcommands\simple\SetLookCommand;
use kim\present\humanoid\command\subcommands\simple\SetNameCommand;
use kim\present\humanoid\command\subcommands\simple\SetPositionCommand;
use kim\present\humanoid\command\subcommands\simple\SetRotationCommand;
use kim\present\humanoid\command\subcommands\simple\SetScaleCommand;
use kim\present\humanoid\command\subcommands\simple\SetSkinCommand;
use kim\present\humanoid\command\subcommands\simple\SetSneakCommand;
use kim\present\humanoid\command\subcommands\simple\ShowListCommand;
use kim\present\humanoid\command\SubCommand;
use kim\present\humanoid\Humanoid as Plugin;
use pocketmine\command\CommandSender;
use function array_shift;

class SetSubCommand extends SubCommand{
    /** @var SimpleSubCommand[] */
    protected static array $subCommands = [];

    public function __construct(PoolCommand $owner){
        parent::__construct($owner, "set");

        // The data names are static, so that other plugins can add their own with addSubCommand()
        self::$subCommands = [];
        self::addSubCommand(new ShowListCommand());
        self::addSubCommand(new SetNameCommand());
        self::addSubCommand(new SetRotationCommand());
        self::addSubCommand(new SetItemCommand());
        self::addSubCommand(new SetArmorCommand());
        self::addSubCommand(new SetSkinCommand());
        self::addSubCommand(new SetCapeCommand());
        self::addSubCommand(new SetGeometryCommand());
        self::addSubCommand(new SetSneakCommand());
        self::addSubCommand(new SetPositionCommand());
        self::addSubCommand(new SetScaleCommand());
        self::addSubCommand(new SetLookCommand());
        self::addSubCommand(new SetEmoteCommand());
    }

    public static function addSubCommand(SimpleSubCommand $subCommand) : void{
        self::$subCommands[] = $subCommand;
    }

    /** @return SimpleSubCommand[] */
    public static function getSubCommands() : array{
        return self::$subCommands;
    }

    /** @param SimpleSubCommand[] $subCommands */
    public static function setSubCommands(array $subCommands) : void{
        self::$subCommands = $subCommands;
    }

    public function onCommand(CommandSender $sender, array $args) : bool{
        if(!isset($args[0])){
            return false;
        }

        $label = array_shift($args);
        foreach(self::$subCommands as $subCommand){
            if($subCommand->checkLabel($label)){
                if($subCommand->onCommand($sender, $args)){
                    $sender->sendMessage(Plugin::$prefix . $this->translate("success"));
                }
                return true;
            }
        }
        $sender->sendMessage(Plugin::$prefix . $this->translate("failure", $label));
        return true;
    }
}
