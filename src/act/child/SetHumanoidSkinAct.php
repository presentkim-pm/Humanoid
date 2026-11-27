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
use pocketmine\entity\Skin;
use pocketmine\player\Player;

class SetHumanoidSkinAct extends PlayerAct implements ClickHumanoidAct{
    /** @param Skin $skin the skin to take the skin image from */
    public function __construct(Player $player, private Skin $skin){
        parent::__construct($player);
    }

    public function onClickHumanoid(PlayerClickHumanoidEvent $event) : void{
        $humanoid = $event->getHumanoid();
        $current = $humanoid->getSkin();
        $humanoid->setSkin(new Skin(
            $current->getSkinId(),
            $this->skin->getSkinData(),
            $current->getCapeData(),
            $current->getGeometryName(),
            $current->getGeometryData()
        ));

        $this->player->sendMessage(Plugin::$prefix . Translation::translate("humanoid-set@success"));
        $event->cancel();
        $this->cancel();
    }
}
