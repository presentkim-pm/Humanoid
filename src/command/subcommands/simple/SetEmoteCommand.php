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

use kim\present\humanoid\act\child\SetHumanoidEmoteAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\command\SimpleSubCommand;
use kim\present\humanoid\entity\Humanoid;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\listener\PlayerEventListener;
use kim\present\humanoid\util\Translation;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;

class SetEmoteCommand extends SimpleSubCommand{
    public function __construct(){
        parent::__construct("emote");
    }

    public function onCommand(CommandSender $sender, array $args) : bool{
        if(!$sender instanceof Player){
            return self::requirePlayer($sender);
        }

        if(!isset($args[0]) || $args[0] === "*"){
            $emoteId = PlayerEventListener::getLastEmote($sender);
            if($emoteId === null){
                $sender->sendMessage(Plugin::$prefix . Translation::translate("command-humanoid-set-emote@no-emote"));
                return false;
            }
        }elseif(strcasecmp($args[0], "off") === 0){
            $emoteId = "";
        }elseif(Uuid::isValid($args[0])){
            $emoteId = $args[0];
        }else{
            $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@invalid", $args[0]));
            return false;
        }

        $interval = Humanoid::DEFAULT_EMOTE_INTERVAL;
        if(isset($args[1])){
            if(!is_numeric($args[1]) || (float) $args[1] <= 0){
                $sender->sendMessage(Plugin::$prefix . Translation::translate("command-generic-failure@invalid", $args[1]));
                return false;
            }
            $interval = max(1, (int) round((float) $args[1] * 20));
        }

        PlayerAct::registerAct(new SetHumanoidEmoteAct($sender, $emoteId, $interval));
        return true;
    }
}
