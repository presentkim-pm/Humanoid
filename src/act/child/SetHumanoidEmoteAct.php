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

namespace kim\present\humanoid\act\child;

use kim\present\humanoid\act\ClickHumanoidAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\event\PlayerClickHumanoidEvent;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\util\Translation;
use pocketmine\player\Player;

class SetHumanoidEmoteAct extends PlayerAct implements ClickHumanoidAct{
    /**
     * @param string $emoteId  the emote uuid, empty to stop the emote
     * @param int    $interval the ticks between the emotes
     */
    public function __construct(Player $player, private string $emoteId, private int $interval){
        parent::__construct($player);
    }

    public function onClickHumanoid(PlayerClickHumanoidEvent $event) : void{
        $humanoid = $event->getHumanoid();
        $humanoid->setEmote($this->emoteId, $this->interval);
        if($this->emoteId !== ""){
            $humanoid->emote($this->emoteId);
        }

        $this->player->sendMessage(Plugin::$prefix . Translation::translate("humanoid-set@success"));
        $event->cancel();
        $this->cancel();
    }
}
