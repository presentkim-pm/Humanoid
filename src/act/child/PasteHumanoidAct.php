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

use kim\present\humanoid\act\InteractAct;
use kim\present\humanoid\act\PlayerAct;
use kim\present\humanoid\entity\Humanoid;
use kim\present\humanoid\Humanoid as Plugin;
use kim\present\humanoid\util\Translation;
use pocketmine\entity\EntityDataHelper;
use pocketmine\entity\Location;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerItemUseEvent;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\player\Player;
use pocketmine\world\Position;

class PasteHumanoidAct extends PlayerAct implements InteractAct{
    public function __construct(Player $player, private CompoundTag $nbt){
        parent::__construct($player);
    }

    /** Pastes the humanoid on the touched block */
    public function onInteract(PlayerInteractEvent $event) : void{
        $position = $event->getBlock()->getPosition();
        $this->paste(new Position($position->x + 0.5, $position->y + 1, $position->z + 0.5, $position->getWorld()));
        $event->cancel();
    }

    /** Pastes the humanoid at the player's position */
    public function onInteractAir(PlayerItemUseEvent $event) : void{
        $this->paste($this->player->getPosition());
        $event->cancel();
    }

    private function paste(Position $position) : void{
        $world = $position->getWorld();
        $nbt = clone $this->nbt;
        $saved = EntityDataHelper::parseLocation($nbt, $world);
        $humanoid = new Humanoid(new Location($position->x, $position->y, $position->z, $world, $saved->yaw, $saved->pitch), $nbt);
        $humanoid->spawnToAll();

        $this->player->sendMessage(Plugin::$prefix . Translation::translate("humanoid-copy@success-paste"));
        $this->cancel();
    }
}
