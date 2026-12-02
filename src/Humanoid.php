<?php

/*
 *
 *  ____  _             _         _____
 * | __ )| |_   _  __ _(_)_ __   |_   _|__  __ _ _ __ ___
 * |  _ \| | | | |/ _` | | '_ \    | |/ _ \/ _` | '_ ` _ \
 * | |_) | | |_| | (_| | | | | |   | |  __/ (_| | | | | | |
 * |____/|_|\__,_|\__, |_|_| |_|   |_|\___|\__,_|_| |_| |_|
 *                |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  Blugin team
 * @link    https://github.com/Blugin
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 */
declare(strict_types=1);

namespace kim\present\humanoid;

use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\command\DynamicEnums;
use kim\present\humanoid\command\HumanoidCommand;
use kim\present\humanoid\config\PluginConfig;
use kim\present\humanoid\entity\Humanoid as HumanoidEntity;
use kim\present\humanoid\feedback\Feedback;
use kim\present\humanoid\listener\PlayerEventListener;
use kim\present\humanoid\task\ActHintTask;
use kim\present\lib\command\BaseCommandTrait;
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use kim\present\lib\command\translator\MessageTranslator;
use kim\present\lib\command\translator\MessageTranslatorHolder;
use kim\present\libmultilingual\traits\MultilingualPluginTrait;
use kim\present\register\resourcepack\ResourcePackRegister;
use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\FirstUseHints;
use pocketmine\command\CommandSender;
use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\EntityFactory;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\resourcepacks\ResourcePackException;
use pocketmine\world\World;
use function file_exists;
use function rename;

class Humanoid extends PluginBase implements MessageTranslatorHolder{
    use MultilingualPluginTrait;
    use BaseCommandTrait;

    /** The ticks between the hints on the action bar, it must be shorter than the time the client shows a message */
    private const HINT_PERIOD = 20;

    /** The resource pack of the plugin (resources/pack) that draws the menu as an icon grid */
    private const RESOURCE_PACK = "pack";

    private static ?Humanoid $instance = null;

    public static function getInstance() : Humanoid{
        return self::$instance ?? throw new \LogicException("Humanoid is not loaded");
    }

    private PluginConfig $pluginConfig;
    private Feedback $feedback;
    private DynamicEnums $enums;

    protected function onLoad() : void{
        self::$instance = $this;

        EntityFactory::getInstance()->register(HumanoidEntity::class, static function(World $world, CompoundTag $nbt) : HumanoidEntity{
            return new HumanoidEntity(EntityDataHelper::parseLocation($nbt, $world), $nbt);
        }, ["Humanoid", "PresentKim:humanoid"]);
    }

    protected function onEnable() : void{
        $this->saveDefaultConfig();
        $this->pluginConfig = PluginConfig::fromConfig($this->getConfig());
        $this->feedback = new Feedback($this->pluginConfig->feedbackSound);
        $this->migrateLangFile();

        $this->registerUiPack();
        CompletionRegistry::getInstance()->activate($this);
        $this->enums = new DynamicEnums();
        $this->enums->updateGeometries($this->getServer()->getOnlinePlayers());
        $this->getServer()->getCommandMap()->register($this->getName(), HumanoidCommand::setup($this, $this->enums));
        FeedbackPreferences::registerCommand($this);

        $this->getServer()->getPluginManager()->registerEvents(new PlayerEventListener($this, $this->enums), $this);
        $this->getScheduler()->scheduleRepeatingTask(new ActHintTask($this->pluginConfig->actTimeout), self::HINT_PERIOD);
    }

    /** Sends the UI pack to the players, which is not required: without it the menu is a plain button list */
    private function registerUiPack() : void{
        try{
            ResourcePackRegister::bindFromResource($this, self::RESOURCE_PACK);
        }catch(ResourcePackException|\InvalidArgumentException $e){
            $this->getLogger()->warning("Could not register the UI resource pack, the menu stays plain: " . $e->getMessage());
        }
    }

    protected function onDisable() : void{
        PlayerAct::cancelAllAct();
    }

    public function getFeedback() : Feedback{
        return $this->feedback;
    }

    public function getPluginConfig() : PluginConfig{
        return $this->pluginConfig;
    }

    /** Shows the action bar hint only the first time the player sees it, in every plugin */
    public function showFirstUseHint(Player $player, string $id, string $messageId) : void{
        try{
            if(!FirstUseHints::once($player, "humanoid." . $id)){
                return;
            }
        }catch(\RuntimeException $e){
            $this->getLogger()->warning("Could not record the hint '$id': " . $e->getMessage());
            return;
        }
        $player->sendActionBarMessage($this->translate($messageId, [], $player));
    }

    /** Makes the commands translate with the language of the player */
    public function getMessageTranslator() : ?MessageTranslator{
        return new ClosureMessageTranslator(function(string $id, array $params, ?CommandSender $sender) : ?string{
            // An unknown id is left to the English messages of libcommand
            if($this->getTranslator()->getFallbackLanguage()->get($id) === null){
                return null;
            }
            return $this->translate($id, $params, $sender);
        });
    }

    /**
     * Sends a translated message with the prefix, in the language of the receiver
     *
     * @param array<int, string|int|float> $params
     */
    public function sendMessage(CommandSender $to, string $id, array $params = []) : void{
        $to->sendMessage($this->translate("prefix", [], $to) . " " . $this->translate($id, $params, $to));
    }

    /**
     * The customized `lang.yml` of the older versions is not read any more: the messages are in `resources/locale` and
     * the names of the commands are in `command.yml`. The file is renamed, so that this is told only once.
     */
    private function migrateLangFile() : void{
        $langFile = $this->getDataFolder() . "lang.yml";
        if(!file_exists($langFile)){
            return;
        }
        $this->getLogger()->warning(
            "lang.yml is not used any more. The messages follow the language of each player, and the names and aliases " .
            "of the commands are in command.yml. The old file was renamed to lang.yml.old"
        );
        if(!@rename($langFile, $langFile . ".old")){
            $this->getLogger()->warning("Could not rename lang.yml, you can delete it");
        }
    }
}
