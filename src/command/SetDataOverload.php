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

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\overload\NamedOverload;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\additions\ConstParameter;
use kim\present\lib\command\parameter\Parameter;
use pocketmine\command\CommandSender;
use pocketmine\network\mcpe\protocol\types\command\CommandOverload;
use function array_shift;
use function count;
use function strcasecmp;

/**
 * One overload of `/humanoid set <data name> <parameters...>`.
 *
 * It is a {@link NamedOverload} of `set` that is chosen by the data name too, so that a wrong value of a data
 * is reported by the overload of that data, not by the first overload of `set`. The name and the aliases of the data
 * name come from `children.set.children.<data>` of `command.yml`.
 */
final class SetDataOverload extends NamedOverload{
    private string $dataName;
    /** @var string[] */
    private array $dataAliases = [];

    public function __construct(BaseCommand $baseCommand, private readonly string $dataLabel, ?CommandConfigData $dataConfig){
        parent::__construct($baseCommand, "set");
        $this->dataName = $dataConfig?->getName() ?? $dataLabel;
        $this->dataAliases = $dataConfig?->getAliases() ?? [];
    }

    public function getDataLabel() : string{
        return $this->dataLabel;
    }

    public function getDataName() : string{
        return $this->dataName;
    }

    /** The messages of a data are `commands.<command>.set.<data>.*` */
    public function getMessageId(string $str) : string{
        return "commands.{$this->baseCommand->getCommandLabel()}.set.{$this->dataLabel}.$str";
    }

    /** The translated name of the word `set` is shared by every data */
    public function getTranslatedName(?CommandSender $sender = null) : string{
        return $this->getBaseCommand()->findMessage("commands.{$this->baseCommand->getCommandLabel()}.set.name", [], $sender)
            ?? $this->getName();
    }

    public function testData(?string $word) : bool{
        if($word === null){
            return false;
        }
        if(strcasecmp($this->dataName, $word) === 0){
            return true;
        }
        foreach($this->dataAliases as $alias){
            if(strcasecmp($alias, $word) === 0){
                return true;
            }
        }
        return false;
    }

    /** The parameter labels are not looked up in `children.set.children`, which holds the data names */
    public function addParameter(Parameter $parameter) : static{
        Overload::addParameter($parameter);
        return $this;
    }

    public function valid(CommandSender $sender, array $args) : bool{
        return $this->testName($args[0] ?? null) && $this->testData($args[1] ?? null) && parent::valid($sender, $args);
    }

    public function parse(CommandSender $sender, array $args, bool $silent = false) : array|int{
        if(!$this->testName($args[0] ?? null) || !$this->testData($args[1] ?? null)){
            return self::ERROR_NAME_MISMATCH;
        }
        return parent::parse($sender, $args, $silent);
    }

    /** @param string[] $args the arguments after `set`, which start with the data name */
    protected function parseArguments(CommandSender $sender, array $args, bool $silent) : array|int{
        array_shift($args);

        // Extra arguments are not ignored, so that `position garbage` is not taken for `position` without a value
        $length = 0;
        foreach($this->parameters as $parameter){
            if($parameter->getLength() === PHP_INT_MAX){
                $length = PHP_INT_MAX;
                break;
            }
            $length += $parameter->getLength();
        }
        if(count($args) > $length){
            return self::ERROR_PARAMETER_INVALID;
        }
        return parent::parseArguments($sender, $args, $silent);
    }

    public function toUsageString(?CommandSender $sender = null) : string{
        $usage = $this->getTranslatedName($sender) . " " . $this->dataName;
        $parameters = Overload::toUsageString($sender);
        return $parameters === "" ? $usage : "$usage $parameters";
    }

    public function toNetwork(?CommandSender $sender = null) : CommandOverload{
        return $this->toNetworkOverload([
            $this->getNameParameter($sender)->prepare($this, $sender),
            (new ConstParameter($this->dataName, $this->dataAliases))->setOverload($this)->prepare($this, $sender),
            ...$this->getParameters($sender)
        ]);
    }
}
