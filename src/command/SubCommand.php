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
use function strcasecmp;

abstract class SubCommand{
    protected Plugin $plugin;
    protected string $strId;
    protected string $permission;
    protected string $label;
    /** @var string[] */
    protected array $aliases = [];
    protected string $usage;

    public function __construct(protected PoolCommand $owner, string $label){
        $this->plugin = $owner->getOwningPlugin();
        $this->strId = "command-{$owner->uname}-$label";
        $this->permission = "{$owner->uname}.cmd.$label";
        $this->updateTranslation();
    }

    public function updateTranslation() : void{
        $this->label = Translation::translate($this->strId);
        $this->aliases = Translation::getArray("{$this->strId}@aliases") ?? [];
        $this->usage = $this->translate("usage");
    }

    public function translate(string $tag, string|int|float ...$params) : string{
        return Translation::translate("{$this->strId}@$tag", ...$params);
    }

    /** @param string[] $args */
    public function execute(CommandSender $sender, array $args) : void{
        if(!$this->checkPermission($sender)){
            $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@permission"));
        }elseif(!$this->onCommand($sender, $args)){
            $sender->sendMessage(KnownTranslationFactory::commands_generic_usage($this->usage));
        }
    }

    public function checkPermission(CommandSender $target) : bool{
        return $target->hasPermission($this->permission);
    }

    /**
     * @param string[] $args
     *
     * @return bool false to show the usage
     */
    abstract public function onCommand(CommandSender $sender, array $args) : bool;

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
