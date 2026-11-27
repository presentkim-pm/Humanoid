<?php

declare(strict_types=1);

namespace kim\present\humanoid\tests;

use kim\present\humanoid\entity\Humanoid;
use kim\present\humanoid\inventory\HumanoidInventory;
use PHPUnit\Framework\TestCase;
use pocketmine\entity\Skin;
use pocketmine\item\VanillaItems;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\convert\LegacySkinAdapter;
use function str_repeat;

final class HumanoidEntityTest extends TestCase{

    public function testSkinSurvivesNbt() : void{
        $skinData = str_repeat("\x01\x02\x03\xff", 64 * 64);
        $skin = new Skin("custom", $skinData, str_repeat("\x05", 8192), "geometry.test", '{"geometry.test":{}}');

        $read = Humanoid::skinFromNbt(CompoundTag::create()->setTag(Humanoid::TAG_SKIN, Humanoid::skinToNbt($skin)));
        self::assertSame("custom", $read->getSkinId());
        self::assertSame($skinData, $read->getSkinData());
        self::assertSame($skin->getCapeData(), $read->getCapeData());
        self::assertSame("geometry.test", $read->getGeometryName());
        self::assertSame($skin->getGeometryData(), $read->getGeometryData());
    }

    public function testSkinOfThePreviousVersionIsRead() : void{
        // The previous versions saved only the skin data, cape data and geometry name
        $skinData = str_repeat("\x07", 64 * 32 * 4);
        $tag = CompoundTag::create()->setTag(Humanoid::TAG_SKIN, CompoundTag::create()
            ->setString("SkinData", $skinData)
            ->setString("CapeData", "")
            ->setString("GeometryName", "geometry.humanoid.customSlim"));

        $skin = Humanoid::skinFromNbt($tag);
        self::assertSame(Humanoid::DEFAULT_SKIN_ID, $skin->getSkinId());
        self::assertSame($skinData, $skin->getSkinData());
        self::assertSame("geometry.humanoid.customSlim", $skin->getGeometryName());

        // and the oldest ones saved them in the root tag
        $root = CompoundTag::create()->setString("SkinData", $skinData)->setString("GeometryName", "geometry.humanoid.custom");
        self::assertSame($skinData, Humanoid::skinFromNbt($root)->getSkinData());
    }

    public function testMissingOrInvalidSkinFallsBackToTransparent() : void{
        $empty = Humanoid::skinFromNbt(new CompoundTag());
        self::assertSame(Humanoid::createEmptySkinData(), $empty->getSkinData());

        $invalid = Humanoid::skinFromNbt(CompoundTag::create()->setTag(Humanoid::TAG_SKIN, CompoundTag::create()->setString("SkinData", "xx")));
        self::assertSame(Humanoid::createEmptySkinData(), $invalid->getSkinData());
    }

    public function testSkinConvertsToProtocolSkin() : void{
        $skinData = (new LegacySkinAdapter())->toSkinData(Humanoid::skinFromNbt(new CompoundTag()));
        self::assertSame(64, $skinData->getSkinImage()->getWidth());
        self::assertSame(["geometry" => ["default" => "geometry.humanoid.custom"]], json_decode($skinData->getResourcePatch(), true));
    }

    public function testInventorySlots() : void{
        self::assertSame(HumanoidInventory::HELMET, HumanoidInventory::getSlotOf(VanillaItems::DIAMOND_HELMET()));
        self::assertSame(HumanoidInventory::CHESTPLATE, HumanoidInventory::getSlotOf(VanillaItems::LEATHER_TUNIC()));
        self::assertSame(HumanoidInventory::LEGGINGS, HumanoidInventory::getSlotOf(VanillaItems::IRON_LEGGINGS()));
        self::assertSame(HumanoidInventory::BOOTS, HumanoidInventory::getSlotOf(VanillaItems::GOLDEN_BOOTS()));
        self::assertSame(HumanoidInventory::HELDITEM, HumanoidInventory::getSlotOf(VanillaItems::DIAMOND_SWORD()));
    }

    public function testInventorySurvivesNbt() : void{
        $inventory = new HumanoidInventory();
        $inventory->setHelmet(VanillaItems::DIAMOND_HELMET());
        $inventory->setHeldItem(VanillaItems::DIAMOND_SWORD());

        $read = HumanoidInventory::nbtDeserialize($inventory->nbtSerialize());
        self::assertTrue($read->getHelmet()->equalsExact(VanillaItems::DIAMOND_HELMET()));
        self::assertTrue($read->getHeldItem()->equalsExact(VanillaItems::DIAMOND_SWORD()));
        self::assertTrue($read->getChestplate()->isNull());
        self::assertTrue($read->getBoots()->isNull());

        self::assertTrue(HumanoidInventory::nbtDeserialize(new CompoundTag())->getHeldItem()->isNull());
    }
}
