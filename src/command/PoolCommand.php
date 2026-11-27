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

namespace kim\present\humanoid\command;

use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\util\Translation;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\lang\KnownTranslationFactory;
use pocketmine\plugin\PluginOwned;
use function array_shift;
use function implode;
use function is_array;

/** A command that dispatches to its sub commands. Every name and message of it comes from the translation. */
class PoolCommand extends Command implements PluginOwned{
    /** @var SubCommand[] */
    protected array $subCommands = [];

    public function __construct(private Plugin $owner, public readonly string $uname){
        parent::__construct(
            Translation::translate("command-$uname"),
            Translation::translate("command-$uname@description")
        );
        $this->setPermission("$uname.cmd");

        $aliases = Translation::getArray("command-$uname@aliases");
        if(is_array($aliases)){
            $this->setAliases($aliases);
        }
        $this->updateUsage();
    }

    public function getOwningPlugin() : Plugin{
        return $this->owner;
    }

    /** Updates the usage that is shown by the help command, with every sub command */
    public function updateUsage() : void{
        $this->setUsage($this->getUsage());
    }

    /** Returns the usage with the sub commands that the sender can use (all of them for null). */
    public function getUsage(?CommandSender $sender = null) : string{
        $labels = [];
        foreach($this->subCommands as $subCommand){
            if($sender === null || $subCommand->checkPermission($sender)){
                $labels[] = $subCommand->getLabel();
            }
        }
        return Translation::translate("command-{$this->uname}@usage", implode(Translation::translate("command-{$this->uname}@usage-separator"), $labels));
    }

    /** @param string[] $args */
    public function execute(CommandSender $sender, string $commandLabel, array $args) : void{
        if(!$this->owner->isEnabled() || !$this->testPermission($sender)){
            return;
        }

        if(isset($args[0])){
            $label = array_shift($args);
            foreach($this->subCommands as $subCommand){
                if($subCommand->checkLabel($label)){
                    $subCommand->execute($sender, $args);
                    return;
                }
            }
        }
        $sender->sendMessage(KnownTranslationFactory::commands_generic_usage($this->getUsage($sender)));
    }

    /** @return SubCommand[] */
    public function getSubCommands() : array{
        return $this->subCommands;
    }

    /** @param class-string<SubCommand> $subCommandClass */
    public function createSubCommand(string $subCommandClass) : void{
        $this->subCommands[] = new $subCommandClass($this);
        $this->updateUsage();
    }
}
