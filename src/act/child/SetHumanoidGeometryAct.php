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
use kim\present\humanoid\util\GeometryUtils;
use pocketmine\entity\Skin;
use pocketmine\player\Player;

class SetHumanoidGeometryAct extends PlayerAct implements ClickHumanoidAct{
    /**
     * @param string|null $geometryData the geometry data that defines the geometry, if it is not a built-in geometry of the client.
     *                                  When it is null, the humanoid's own geometry data is kept if it defines the geometry.
     */
    public function __construct(Player $player, private string $geometryName, private ?string $geometryData = null){
        parent::__construct($player);
    }

    public function onClickHumanoid(PlayerClickHumanoidEvent $event) : void{
        $humanoid = $event->getHumanoid();
        $current = $humanoid->getSkin();
        $geometryData = $this->geometryData ?? (GeometryUtils::defines($current->getGeometryData(), $this->geometryName) ? $current->getGeometryData() : "");
        $humanoid->setSkin(new Skin(
            $current->getSkinId(),
            $current->getSkinData(),
            $current->getCapeData(),
            $this->geometryName,
            $geometryData
        ));

        $this->player->sendMessage(Plugin::$prefix . Translation::translate("humanoid-set@success"));
        $event->cancel();
        $this->cancel();
    }
}
