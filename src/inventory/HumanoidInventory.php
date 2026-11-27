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

namespace kim\present\humanoid\inventory;

use pocketmine\inventory\SimpleInventory;
use pocketmine\item\Armor;
use pocketmine\item\Item;
use pocketmine\nbt\tag\CompoundTag;

/** The armors and the held item of a humanoid */
class HumanoidInventory extends SimpleInventory{
    public const HELMET = 0;
    public const CHESTPLATE = 1;
    public const LEGGINGS = 2;
    public const BOOTS = 3;
    public const HELDITEM = 4;

    private const TAGS = [
        self::HELMET => "Helmet",
        self::CHESTPLATE => "Chestplate",
        self::LEGGINGS => "Leggings",
        self::BOOTS => "Boots",
        self::HELDITEM => "HeldItem",
    ];

    public function __construct(){
        parent::__construct(5);
    }

    /** Returns the slot the item goes to : its armor slot, or the held item slot for anything else */
    public static function getSlotOf(Item $item) : int{
        return $item instanceof Armor ? $item->getArmorSlot() : self::HELDITEM;
    }

    /** @throws \pocketmine\data\SavedDataLoadingException */
    public static function nbtDeserialize(CompoundTag $tag) : self{
        $inventory = new self();
        foreach(self::TAGS as $slot => $name){
            $itemTag = $tag->getCompoundTag($name);
            if($itemTag !== null){
                $inventory->setItem($slot, Item::nbtDeserialize($itemTag));
            }
        }
        return $inventory;
    }

    public function nbtSerialize() : CompoundTag{
        $tag = CompoundTag::create();
        foreach(self::TAGS as $slot => $name){
            $item = $this->getItem($slot);
            if(!$item->isNull()){
                $tag->setTag($name, $item->nbtSerialize($slot));
            }
        }
        return $tag;
    }

    public function setHelmet(Item $item) : void{
        $this->setItem(self::HELMET, $item);
    }

    public function setChestplate(Item $item) : void{
        $this->setItem(self::CHESTPLATE, $item);
    }

    public function setLeggings(Item $item) : void{
        $this->setItem(self::LEGGINGS, $item);
    }

    public function setBoots(Item $item) : void{
        $this->setItem(self::BOOTS, $item);
    }

    public function setHeldItem(Item $item) : void{
        $this->setItem(self::HELDITEM, $item);
    }

    public function getHelmet() : Item{
        return $this->getItem(self::HELMET);
    }

    public function getChestplate() : Item{
        return $this->getItem(self::CHESTPLATE);
    }

    public function getLeggings() : Item{
        return $this->getItem(self::LEGGINGS);
    }

    public function getBoots() : Item{
        return $this->getItem(self::BOOTS);
    }

    public function getHeldItem() : Item{
        return $this->getItem(self::HELDITEM);
    }
}
