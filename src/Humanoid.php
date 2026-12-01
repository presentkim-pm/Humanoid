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

namespace kim\present\humanoid;

use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\command\PoolCommand;
use kim\present\humanoid\command\subcommands\AddSubCommand;
use kim\present\humanoid\command\subcommands\CancelSubCommand;
use kim\present\humanoid\command\subcommands\CopySubCommand;
use kim\present\humanoid\command\subcommands\ListSubCommand;
use kim\present\humanoid\command\subcommands\RemoveSubCommand;
use kim\present\humanoid\command\subcommands\SetSubCommand;
use kim\present\humanoid\command\subcommands\TeleportSubCommand;
use kim\present\humanoid\entity\Humanoid as HumanoidEntity;
use kim\present\humanoid\listener\PlayerEventListener;
use kim\present\humanoid\util\Translation;
use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\EntityFactory;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\plugin\PluginBase;
use pocketmine\world\World;
use function dirname;
use function fclose;
use function file_exists;
use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function is_string;
use function mkdir;
use function stream_get_contents;

class Humanoid extends PluginBase{
    public static string $prefix = "";

    private static ?Humanoid $instance = null;

    public static function getInstance() : Humanoid{
        return self::$instance ?? throw new \LogicException("Humanoid is not loaded");
    }

    private PoolCommand $poolCommand;

    protected function onLoad() : void{
        self::$instance = $this;

        EntityFactory::getInstance()->register(HumanoidEntity::class, static function(World $world, CompoundTag $nbt) : HumanoidEntity{
            return new HumanoidEntity(EntityDataHelper::parseLocation($nbt, $world), $nbt);
        }, ["Humanoid", "PresentKim:humanoid"]);
    }

    protected function onEnable() : void{
        Translation::setLogger($this->getLogger());
        if(!$this->loadTranslation()){
            $this->getServer()->getPluginManager()->disablePlugin($this);
            return;
        }
        self::$prefix = Translation::translate("prefix");

        $this->poolCommand = new PoolCommand($this, "humanoid");
        $this->poolCommand->createSubCommand(AddSubCommand::class);
        $this->poolCommand->createSubCommand(SetSubCommand::class);
        $this->poolCommand->createSubCommand(RemoveSubCommand::class);
        $this->poolCommand->createSubCommand(CopySubCommand::class);
        $this->poolCommand->createSubCommand(CancelSubCommand::class);
        $this->poolCommand->createSubCommand(ListSubCommand::class);
        $this->poolCommand->createSubCommand(TeleportSubCommand::class);
        $this->getServer()->getCommandMap()->register($this->getName(), $this->poolCommand);

        $this->getServer()->getPluginManager()->registerEvents(new PlayerEventListener(), $this);
    }

    protected function onDisable() : void{
        PlayerAct::cancelAllAct();
    }

    /**
     * Loads the bundled English table as the fallback, and the `lang.yml` of the data folder.
     * The data folder's file is created from the bundled file of the server's language (or English) on the first run.
     */
    private function loadTranslation() : bool{
        try{
            $default = $this->readResource("lang/eng.yml") ?? throw new \RuntimeException("The bundled lang/eng.yml is missing");
            Translation::loadFromContents($default, true);

            $langFile = $this->getDataFolder() . "lang.yml";
            if(!file_exists($langFile)){
                $language = $this->getServer()->getLanguage()->getLang();
                $contents = $this->readResource("lang/$language.yml") ?? $default;
                $this->saveFile($langFile, $contents);
            }else{
                $contents = file_get_contents($langFile);
                if($contents === false){
                    throw new \RuntimeException("Failed to read $langFile");
                }
            }
            Translation::loadFromContents($contents);
        }catch(\RuntimeException | \InvalidArgumentException $e){
            $this->getLogger()->critical("Failed to load the translation : " . $e->getMessage());
            return false;
        }
        return true;
    }

    private function readResource(string $name) : ?string{
        $stream = $this->getResource($name);
        if($stream === null){
            return null;
        }
        try{
            $contents = stream_get_contents($stream);
        }finally{
            fclose($stream);
        }
        return is_string($contents) ? $contents : null;
    }

    private function saveFile(string $path, string $contents) : void{
        $folder = dirname($path);
        if(!is_dir($folder) && !mkdir($folder, 0777, true) && !is_dir($folder)){
            throw new \RuntimeException("Failed to create $folder");
        }
        if(file_put_contents($path, $contents) === false){
            throw new \RuntimeException("Failed to write $path");
        }
    }
}
