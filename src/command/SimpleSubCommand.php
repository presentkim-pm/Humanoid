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
use kim\present\humanoid\util\Utils;
use pocketmine\command\CommandSender;
use pocketmine\lang\KnownTranslationFactory;
use pocketmine\player\Player;
use function strcasecmp;

/** A data name of the `set` sub command */
abstract class SimpleSubCommand{
    protected string $label;
    /** @var string[] */
    protected array $aliases = [];
    protected string $usage;

    public function __construct(public readonly string $uname){
        $this->updateTranslation();
    }

    public function updateTranslation() : void{
        $this->label = Translation::translate("command-humanoid-set-{$this->uname}");
        $this->aliases = Translation::getArray("command-humanoid-set-{$this->uname}@aliases") ?? [];
        $this->usage = Translation::translate("command-humanoid-set-{$this->uname}@usage");
    }

    /**
     * @param string[] $args
     *
     * @return bool true if the act was registered (the sender is told to touch the humanoid)
     */
    abstract public function onCommand(CommandSender $sender, array $args) : bool;

    /** Tells a non-player sender that the command is for players only, and returns whether the sender is a player */
    protected static function requirePlayer(CommandSender $sender) : bool{
        if($sender instanceof Player){
            return true;
        }
        $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@in-game"));
        return false;
    }

    protected function sendUsage(CommandSender $sender) : void{
        $sender->sendMessage(KnownTranslationFactory::commands_generic_usage($this->usage));
    }

    public function checkLabel(string $label) : bool{
        return strcasecmp($label, $this->label) === 0 || Utils::in_arrayi($label, $this->aliases);
    }

    public function getLabel() : string{
        return $this->label;
    }

    public function setLabel(string $label) : void{
        $this->label = $label;
    }

    /** @return string[] */
    public function getAliases() : array{
        return $this->aliases;
    }

    /** @param string[] $aliases */
    public function setAliases(array $aliases) : void{
        $this->aliases = $aliases;
    }

    public function getUsage() : string{
        return $this->usage;
    }

    public function setUsage(string $usage) : void{
        $this->usage = $usage;
    }
}
