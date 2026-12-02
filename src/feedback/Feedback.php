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

namespace kim\present\humanoid\feedback;

use kim\present\utils\playsound\FeedbackSounds;
use pocketmine\entity\Entity;
use pocketmine\player\Player;
use pocketmine\world\particle\HappyVillagerParticle;
use function lcg_value;

/** The sounds and the particles that tell the player how an act went */
final class Feedback{
    private const PARTICLE_COUNT = 6;

    public function __construct(private readonly bool $soundEnabled){}

    /** A humanoid was selected or changed: a confirm sound for the player and a small sparkle on the humanoid */
    public function confirm(Player $player, ?Entity $target = null) : void{
        if($this->soundEnabled){
            FeedbackSounds::confirm()->send($player);
        }
        if($target === null || $target->isClosed()){
            return;
        }
        $world = $target->getWorld();
        $center = $target->getEyePos();
        for($i = 0; $i < self::PARTICLE_COUNT; ++$i){
            $world->addParticle(
                $center->add(lcg_value() - 0.5, lcg_value() - 1.0, lcg_value() - 0.5),
                new HappyVillagerParticle()
            );
        }
    }

    /** A menu was opened */
    public function open(Player $player) : void{
        if($this->soundEnabled){
            FeedbackSounds::open()->send($player);
        }
    }

    /** A risky act is about to happen: a confirm form was opened */
    public function warn(Player $player) : void{
        if($this->soundEnabled){
            FeedbackSounds::warn()->send($player);
        }
    }

    /** Something was removed for good */
    public function dispose(Player $player) : void{
        if($this->soundEnabled){
            FeedbackSounds::dispose()->send($player);
        }
    }

    /** The act was cancelled or failed */
    public function error(Player $player) : void{
        if($this->soundEnabled){
            FeedbackSounds::error()->send($player);
        }
    }
}
