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

namespace kim\present\humanoid\entity;

use kim\present\humanoid\event\PlayerClickHumanoidEvent;
use kim\present\humanoid\inventory\HumanoidInventory;
use kim\present\traits\humanoid\HumanoidTrait;
use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\InvalidSkinException;
use pocketmine\entity\Location;
use pocketmine\entity\Skin;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\inventory\CallbackInventoryListener;
use pocketmine\inventory\Inventory;
use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\convert\LegacySkinAdapter;
use pocketmine\network\mcpe\NetworkBroadcastUtils;
use pocketmine\network\mcpe\protocol\EmotePacket;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\MovePlayerPacket;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStack;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\player\Player;
use Ramsey\Uuid\Uuid;
use function str_repeat;

/** A humanoid (player-looking) entity that does not move, take damage or tick */
class Humanoid extends Entity{
    use HumanoidTrait{
        sendSpawnPacket as private traitSendSpawnPacket;
    }

    public const TAG_INVENTORY = "Inventory";
    public const TAG_SKIN = "Skin";
    public const TAG_SKIN_ID = "SkinId";
    public const TAG_SKIN_DATA = "SkinData";
    public const TAG_CAPE_DATA = "CapeData";
    public const TAG_GEOMETRY_NAME = "GeometryName";
    public const TAG_GEOMETRY_DATA = "GeometryData";
    public const TAG_SNEAK = "Sneak";
    public const TAG_SCALE = "Scale";
    public const TAG_LOOK_RANGE = "LookRange";
    public const TAG_EMOTE_ID = "EmoteId";
    public const TAG_EMOTE_INTERVAL = "EmoteInterval";

    public const DEFAULT_SKIN_ID = "humanoid";
    public const DEFAULT_LOOK_RANGE = 8.0;
    public const DEFAULT_EMOTE_INTERVAL = 200;

    /** The ticks between the checks of the nearby players to look at */
    private const LOOK_PERIOD = 2;
    /** A rotation that changes less than this (in degrees) is not sent again */
    private const LOOK_THRESHOLD = 1.0;

    protected Skin $skin;
    protected HumanoidInventory $inventory;
    protected bool $sneaking = false;

    /** The range (in blocks) in which the humanoid looks at the players, 0 to not look at them */
    protected float $lookRange = 0.0;
    /**
     * The rotation each viewer sees now, [yaw, pitch] by the player's entity id
     *
     * @var array<int, array{float, float}>
     */
    private array $sentRotations = [];

    /** The emote (uuid) that the humanoid plays repeatedly, empty to play no emote */
    protected string $emoteId = "";
    /** The ticks between the emotes */
    protected int $emoteInterval = self::DEFAULT_EMOTE_INTERVAL;
    private int $emoteCooldown = 0;

    public static function getNetworkTypeId() : string{
        return EntityIds::PLAYER;
    }

    protected function getInitialSizeInfo() : EntitySizeInfo{
        return new EntitySizeInfo(1.8, 0.6, 1.62);
    }

    protected function getInitialDragMultiplier() : float{
        return 0.02;
    }

    protected function getInitialGravity() : float{
        return 0.08;
    }

    /** Spawns a new humanoid to the players who can see it */
    public static function spawn(Location $location, Skin $skin, string $nameTag = "", ?Item $heldItem = null) : self{
        $humanoid = new self($location, CompoundTag::create()->setTag(self::TAG_SKIN, self::skinToNbt($skin)));
        if($nameTag !== ""){
            $humanoid->setNameTag($nameTag);
        }
        if($heldItem !== null){
            $humanoid->getInventory()->setHeldItem($heldItem);
        }
        $humanoid->spawnToAll();
        return $humanoid;
    }

    public function getName() : string{
        return $this->getNameTag();
    }

    public function getInventory() : HumanoidInventory{
        return $this->inventory;
    }

    public function getSkin() : Skin{
        return $this->skin;
    }

    public function setSkin(Skin $skin) : void{
        $this->skinData = (new LegacySkinAdapter())->toSkinData($skin);
        $this->skin = $skin;
        $this->sendSkin();
    }

    public function isSneaking() : bool{
        return $this->sneaking;
    }

    public function setSneaking(bool $value = true) : void{
        if($this->sneaking !== $value){
            $this->sneaking = $value;
            $this->networkPropertiesDirty = true;
            $this->scheduleUpdate();
        }
    }

    public function getLookRange() : float{
        return $this->lookRange;
    }

    /** Makes the humanoid look at the nearest player in the range (in blocks) to each viewer, 0 to stop it */
    public function setLookRange(float $range) : void{
        $this->lookRange = max(0.0, $range);
        if($this->lookRange <= 0.0){
            $this->resetLook();
        }
        $this->scheduleUpdate();
    }

    public function getEmoteId() : string{
        return $this->emoteId;
    }

    public function getEmoteInterval() : int{
        return $this->emoteInterval;
    }

    /**
     * Makes the humanoid play the emote repeatedly, empty to stop it
     *
     * @param int $interval the ticks between the emotes
     */
    public function setEmote(string $emoteId, int $interval = self::DEFAULT_EMOTE_INTERVAL) : void{
        $this->emoteId = $emoteId;
        $this->emoteInterval = max(1, $interval);
        $this->emoteCooldown = 0;
        $this->scheduleUpdate();
    }

    /** Plays the emote to the viewers once */
    public function emote(string $emoteId) : void{
        NetworkBroadcastUtils::broadcastPackets($this->hasSpawned, [EmotePacket::create(
            $this->id,
            $emoteId,
            0,
            "",
            "",
            EmotePacket::FLAG_SERVER | EmotePacket::FLAG_MUTE_ANNOUNCEMENT
        )]);
    }

    public function setNameTag(string $name) : void{
        parent::setNameTag($name);
        $this->scheduleUpdate();
    }

    public function setScale(float $value) : void{
        parent::setScale($value);
        $this->scheduleUpdate();
    }

    public function saveNBT() : CompoundTag{
        $nbt = parent::saveNBT();
        $nbt->setTag(self::TAG_INVENTORY, $this->inventory->nbtSerialize());
        $nbt->setTag(self::TAG_SKIN, self::skinToNbt($this->skin));
        $nbt->setByte(self::TAG_SNEAK, $this->sneaking ? 1 : 0);
        $nbt->setFloat(self::TAG_SCALE, $this->getScale());
        $nbt->setFloat(self::TAG_LOOK_RANGE, $this->lookRange);
        $nbt->setString(self::TAG_EMOTE_ID, $this->emoteId);
        $nbt->setInt(self::TAG_EMOTE_INTERVAL, $this->emoteInterval);
        return $nbt;
    }

    public static function skinToNbt(Skin $skin) : CompoundTag{
        return CompoundTag::create()
            ->setString(self::TAG_SKIN_ID, $skin->getSkinId())
            ->setString(self::TAG_SKIN_DATA, $skin->getSkinData())
            ->setString(self::TAG_CAPE_DATA, $skin->getCapeData())
            ->setString(self::TAG_GEOMETRY_NAME, $skin->getGeometryName())
            ->setString(self::TAG_GEOMETRY_DATA, $skin->getGeometryData());
    }

    /**
     * Reads the skin saved by {@link Humanoid::skinToNbt()}, or by the older versions of this plugin
     * (that saved the skin without its id and geometry data, and the skin data and geometry name out of the skin tag).
     */
    public static function skinFromNbt(CompoundTag $nbt) : Skin{
        $tag = $nbt->getCompoundTag(self::TAG_SKIN) ?? $nbt;
        $skinId = $tag->getString(self::TAG_SKIN_ID, self::DEFAULT_SKIN_ID);
        $skinData = $tag->getString(self::TAG_SKIN_DATA, "");
        try{
            return new Skin(
                $skinId === "" ? self::DEFAULT_SKIN_ID : $skinId,
                $skinData === "" ? self::createEmptySkinData() : $skinData,
                $tag->getString(self::TAG_CAPE_DATA, ""),
                $tag->getString(self::TAG_GEOMETRY_NAME, ""),
                $tag->getString(self::TAG_GEOMETRY_DATA, "")
            );
        }catch(InvalidSkinException){
            return new Skin(self::DEFAULT_SKIN_ID, self::createEmptySkinData());
        }
    }

    /** A fully transparent 64x64 skin */
    public static function createEmptySkinData() : string{
        return str_repeat("\x00", 64 * 64 * 4);
    }

    protected function initEntity(CompoundTag $nbt) : void{
        parent::initEntity($nbt);

        $this->setHasGravity(false);
        $this->uuid = Uuid::uuid4();

        $inventoryTag = $nbt->getCompoundTag(self::TAG_INVENTORY);
        $this->inventory = $inventoryTag !== null ? HumanoidInventory::nbtDeserialize($inventoryTag) : new HumanoidInventory();
        $this->heldItem = $this->inventory->getHeldItem();
        $this->inventory->getListeners()->add(CallbackInventoryListener::onAnyChange(function(Inventory $inventory) : void{
            $this->onInventoryChange();
        }));

        $this->skin = self::skinFromNbt($nbt);
        $this->skinData = (new LegacySkinAdapter())->toSkinData($this->skin);

        $this->sneaking = $nbt->getByte(self::TAG_SNEAK, 0) !== 0;
        $scale = $nbt->getFloat(self::TAG_SCALE, 1.0);
        if($scale > 0 && $scale !== 1.0){
            $this->setScale($scale);
        }

        $this->lookRange = max(0.0, $nbt->getFloat(self::TAG_LOOK_RANGE, 0.0));
        $this->emoteId = $nbt->getString(self::TAG_EMOTE_ID, "");
        $this->emoteInterval = max(1, $nbt->getInt(self::TAG_EMOTE_INTERVAL, self::DEFAULT_EMOTE_INTERVAL));
    }

    /** Keeps ticking while the humanoid looks at the players or plays an emote */
    public function onUpdate(int $currentTick) : bool{
        $hasUpdate = parent::onUpdate($currentTick);
        if($this->closed){
            return false;
        }

        if($this->lookRange > 0.0 && $currentTick % self::LOOK_PERIOD === 0){
            $this->lookAtViewers();
        }
        if($this->emoteId !== "" && --$this->emoteCooldown <= 0){
            $this->emoteCooldown = $this->emoteInterval;
            $this->emote($this->emoteId);
        }
        return $hasUpdate || $this->lookRange > 0.0 || $this->emoteId !== "";
    }

    /**
     * Turns the head of the humanoid to each viewer in the range, only for that viewer,
     * so the saved rotation does not change and every viewer sees it looking at themselves.
     */
    private function lookAtViewers() : void{
        $eyeY = $this->location->y + $this->getEyeHeight();
        foreach($this->hasSpawned as $player){
            $eye = $player->getEyePos();
            $dx = $eye->x - $this->location->x;
            $dz = $eye->z - $this->location->z;
            $dy = $eye->y - $eyeY;
            if($player->getWorld() === $this->getWorld() && $dx ** 2 + $dy ** 2 + $dz ** 2 <= $this->lookRange ** 2){
                $yaw = fmod(atan2($dz, $dx) / M_PI * 180 - 90 + 360, 360);
                $pitch = -atan2($dy, sqrt($dx ** 2 + $dz ** 2)) / M_PI * 180;
            }else{
                $yaw = $this->location->yaw;
                $pitch = $this->location->pitch;
            }
            $this->sendRotation($player, $yaw, $pitch);
        }
    }

    /** Sends the saved rotation to the viewers that saw the humanoid looking at them */
    private function resetLook() : void{
        foreach($this->hasSpawned as $player){
            $this->sendRotation($player, $this->location->yaw, $this->location->pitch);
        }
        $this->sentRotations = [];
    }

    private function sendRotation(Player $player, float $yaw, float $pitch) : void{
        $id = $player->getId();
        [$sentYaw, $sentPitch] = $this->sentRotations[$id] ?? [$this->location->yaw, $this->location->pitch];
        $yawDiff = abs(fmod($yaw - $sentYaw + 540, 360) - 180);
        if($yawDiff < self::LOOK_THRESHOLD && abs($pitch - $sentPitch) < self::LOOK_THRESHOLD){
            return;
        }
        $this->sentRotations[$id] = [$yaw, $pitch];
        if(!$player->isConnected()){
            return;
        }
        $player->getNetworkSession()->sendDataPacket(MovePlayerPacket::simple(
            $this->id,
            $this->getOffsetPosition($this->location),
            $pitch,
            $yaw,
            $yaw,
            MovePlayerPacket::MODE_NORMAL,
            $this->onGround,
            0,
            0
        ));
    }

    public function despawnFrom(Player $player, bool $send = true) : void{
        unset($this->sentRotations[$player->getId()]);
        parent::despawnFrom($player, $send);
    }

    private function onInventoryChange() : void{
        $held = $this->inventory->getHeldItem();
        if(!$held->equalsExact($this->getItemInHand())){
            $this->setItemInHand($held);
        }
        $this->sendArmors($this->getViewers());
    }

    protected function syncNetworkData(EntityMetadataCollection $properties) : void{
        parent::syncNetworkData($properties);
        $properties->setGenericFlag(EntityMetadataFlags::SNEAKING, $this->sneaking);
    }

    protected function sendSpawnPacket(Player $player) : void{
        $this->traitSendSpawnPacket($player);
        $this->sendArmors([$player]);
    }

    /** @param Player[] $targets */
    public function sendArmors(array $targets) : void{
        foreach($targets as $player){
            if(!$player->isConnected()){
                continue;
            }

            // The items are converted with each session's own type converter, as it can differ per protocol
            $converter = $player->getNetworkSession()->getTypeConverter();
            $player->getNetworkSession()->sendDataPacket(MobArmorEquipmentPacket::create(
                $this->id,
                ItemStackWrapper::legacy($converter->coreItemStackToNet($this->inventory->getHelmet())),
                ItemStackWrapper::legacy($converter->coreItemStackToNet($this->inventory->getChestplate())),
                ItemStackWrapper::legacy($converter->coreItemStackToNet($this->inventory->getLeggings())),
                ItemStackWrapper::legacy($converter->coreItemStackToNet($this->inventory->getBoots())),
                new ItemStackWrapper(0, ItemStack::null())
            ));
        }
    }

    /** A humanoid takes no damage; a punch from a player is reported as a click */
    public function attack(EntityDamageEvent $source) : void{
        if(!$source->isCancelled() && $source instanceof EntityDamageByEntityEvent){
            $damager = $source->getDamager();
            if($damager instanceof Player){
                (new PlayerClickHumanoidEvent($damager, $this, PlayerClickHumanoidEvent::LEFT_CLICK))->call();
            }
        }
        $source->cancel();
    }

    public function onInteract(Player $player, Vector3 $clickPos) : bool{
        (new PlayerClickHumanoidEvent($player, $this, PlayerClickHumanoidEvent::RIGHT_CLICK))->call();
        return true;
    }

    public function isFireProof() : bool{
        return true;
    }

    public function canBeMovedByCurrents() : bool{
        return false;
    }

    /** A humanoid never moves by itself */
    protected function move(float $dx, float $dy, float $dz) : void{
    }

    public function setRotation(float $yaw, float $pitch) : void{
        parent::setRotation($yaw, $pitch);
        $this->sentRotations = []; // the move packet sends the new rotation to every viewer
    }

    public function teleport(Vector3 $pos, ?float $yaw = null, ?float $pitch = null) : bool{
        if(parent::teleport($pos, $yaw, $pitch)){
            $this->sentRotations = [];
            $this->spawnToAll(); // spawns it to the players of the new world
            return true;
        }
        return false;
    }

    protected function destroyCycles() : void{
        $this->inventory->getListeners()->clear();
        parent::destroyCycles();
    }
}
