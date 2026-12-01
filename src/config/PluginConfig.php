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

namespace kim\present\humanoid\config;

use pocketmine\utils\Config;
use function is_bool;
use function is_int;
use function max;

/** The values of `config.yml` */
final readonly class PluginConfig{
    private function __construct(
        /** Whether the feedback sounds are played */
        public bool $feedbackSound,
        /** Seconds before an unfinished act is cancelled, 0 to wait forever */
        public int $actTimeout
    ){}

    public static function fromConfig(Config $config) : self{
        $feedbackSound = $config->get("feedback-sound", true);
        $actTimeout = $config->get("act-timeout", 60);
        return new self(
            is_bool($feedbackSound) ? $feedbackSound : true,
            is_int($actTimeout) ? max(0, $actTimeout) : 60
        );
    }
}
