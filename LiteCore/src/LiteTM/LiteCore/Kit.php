<?php

/**
 *  _     _ _      _____ __  __
 * | |   (_) |__  |   _|  \/  |
 * | |   | | __/ _ \| | | |\/| |
 * | |___| | ||  __/| | | |  | |
 * |_____|_|\__\___||_| |_|  |_|
 * LiteCore
 * Made by LiteTM (LiteTeam).
 * Open source; free to use, modify, and share.
 * Keep this attribution and DISCLAIMER.txt with copies and forks.
 */

declare(strict_types=1);

namespace LiteTM\LiteCore;

use pocketmine\block\utils\DyeColor;
use pocketmine\block\VanillaBlocks;
use pocketmine\color\Color;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\item\Armor;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\item\Item;
use pocketmine\item\PotionType;
use pocketmine\item\VanillaItems;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

/** Every kit (lobby, queue, FFA and duel) plus Kit::toLobby(). */
final class Kit {
	private const FOREVER = 0x7fffffff;

	private static function clear(Player $player) : void {
		$player->getInventory()->clearAll();
		$player->getArmorInventory()->clearAll();
		$player->getCursorInventory()->clearAll();
		$player->getOffHandInventory()->clearAll();
		$player->getEffects()->clear();
		$player->setHealth($player->getMaxHealth());
		$player->setAllowFlight(false);
		$player->setFlying(false);
	}

	private static function enchant(Item $item, int $protection, int $sharpness, int $unbreaking) : Item {
		if ($protection > 0) {
			$item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::PROTECTION(), $protection));
		}
		if ($sharpness > 0) {
			$item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::SHARPNESS(), $sharpness));
		}
		if ($unbreaking > 0) {
			$item->addEnchantment(new EnchantmentInstance(VanillaEnchantments::UNBREAKING(), $unbreaking));
		}
		return $item;
	}

	private static function wear(Player $player, array $armor) : void {
		$inv = $player->getArmorInventory();
		$inv->setHelmet($armor[0]);
		$inv->setChestplate($armor[1]);
		$inv->setLeggings($armor[2]);
		$inv->setBoots($armor[3]);
	}

	/** Sends the player to the lobby spawn and gives the lobby kit (or the queue kit if they are queued). */
	public static function toLobby(Player $player) : void {
		$player->setNoClientPredictions(false);
		$reset = function() use ($player) : void {
			PlayerData::setArena($player, Main::LOBBY);
			self::sendLobbyKit($player);
			if (Main::getInstance()->getQueueManager()->isInQueue($player)) {
				self::sendQueueKit($player);
			}
		};
		if (!SafeTeleport::to($player, SafeTeleport::lobbySpawn(), $reset)) {
			$reset(); // lobby has no safe spawn: still reset the player where they stand
		}
	}

	public static function sendLobbyKit(Player $player) : void {
		self::clear($player);
		$player->setGamemode(GameMode::ADVENTURE);
		$player->getHungerManager()->setFood(20);
		$player->getHungerManager()->setEnabled(false);
		$player->setMaxHealth(20);
		$player->setHealth(20);
		$player->getInventory()->setHeldItemIndex(0);
		$inv = $player->getInventory();
		$inv->setItem(0, VanillaItems::DIAMOND_SWORD()->setCustomName(Main::THEME . "» FFA"));
		$inv->setItem(1, VanillaItems::IRON_SWORD()->setCustomName(Main::THEME . "» DUELS"));
		$inv->setItem(8, VanillaItems::BOOK()->setCustomName(Main::THEME . "» COSMETICS"));
	}

	public static function sendQueueKit(Player $player) : void {
		$player->getInventory()->clearAll();
		$player->getInventory()->setItem(8, VanillaItems::DYE()->setColor(DyeColor::RED)->setCustomName(TextFormat::RED . "Leave Queue"));
	}

	public static function sendFfaKit(Player $player, string $arena) : void {
		match ($arena) {
			Main::NODEBUFF_FFA => self::sendNodebuffKit($player),
			Main::SUMO_FFA => self::sendSumoKit($player),
			Main::BUILD_FFA => self::sendBuildFfaKit($player),
			Main::MIDFIGHT_FFA => self::sendMidfightKit($player),
			default => null,
		};
	}

	public static function sendNodebuffKit(Player $player) : void {
		self::clear($player);
		$player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(), self::FOREVER, 0, false));
		$inv = $player->getInventory();
		$inv->addItem(self::enchant(VanillaItems::DIAMOND_SWORD(), 0, 2, 3));
		$inv->addItem(VanillaItems::ENDER_PEARL()->setCount(16));
		$inv->addItem(VanillaItems::SPLASH_POTION()->setType(PotionType::STRONG_HEALING)->setCount(34));
		self::wear($player, [
			self::enchant(VanillaItems::DIAMOND_HELMET(), 1, 0, 3),
			self::enchant(VanillaItems::DIAMOND_CHESTPLATE(), 1, 0, 3),
			self::enchant(VanillaItems::DIAMOND_LEGGINGS(), 1, 0, 3),
			self::enchant(VanillaItems::DIAMOND_BOOTS(), 1, 0, 3),
		]);
	}

	public static function sendSumoKit(Player $player) : void {
		self::clear($player);
		$player->getInventory()->setItem(0, VanillaItems::STICK());

		$player->getEffects()->add(new EffectInstance(VanillaEffects::RESISTANCE(), self::FOREVER, 100, false));
	}

	public static function sendBuildFfaKit(Player $player) : void {
		self::clear($player);
		$inv = $player->getInventory();
		$inv->addItem(self::enchant(VanillaItems::IRON_SWORD(), 0, 1, 20));
		$inv->addItem(VanillaBlocks::SANDSTONE()->asItem()->setCount(64));
		$inv->addItem(VanillaBlocks::SANDSTONE()->asItem()->setCount(64));
		$inv->setItem(4, VanillaItems::ENDER_PEARL()->setCount(2));
		$inv->addItem(VanillaItems::GOLDEN_APPLE()->setCount(5));
		$inv->addItem(self::enchant(VanillaItems::DIAMOND_PICKAXE(), 0, 0, 20));
		self::wear($player, [
			self::enchant(VanillaItems::IRON_HELMET(), 2, 0, 20),
			self::enchant(VanillaItems::IRON_CHESTPLATE(), 2, 0, 20),
			self::enchant(VanillaItems::IRON_LEGGINGS(), 2, 0, 20),
			self::enchant(VanillaItems::IRON_BOOTS(), 2, 0, 20),
		]);
	}

	public static function sendMidfightKit(Player $player) : void {
		self::clear($player);
		$player->getInventory()->addItem(self::enchant(VanillaItems::DIAMOND_SWORD(), 0, 0, 3));
		self::wear($player, [
			self::enchant(VanillaItems::DIAMOND_HELMET(), 0, 0, 3),
			self::enchant(VanillaItems::DIAMOND_CHESTPLATE(), 0, 0, 3),
			self::enchant(VanillaItems::DIAMOND_LEGGINGS(), 0, 0, 3),
			self::enchant(VanillaItems::DIAMOND_BOOTS(), 0, 0, 3),
		]);
	}

	public static function sendBoxingKit(Player $player) : void {
		self::clear($player);
		$player->getInventory()->setItem(0, VanillaItems::GOLDEN_SWORD()->setCustomName("§r§6Boxing Glove"));
	}

	public static function sendBoxingEffects(Player $player) : void {
		$player->getEffects()->add(new EffectInstance(VanillaEffects::SPEED(), self::FOREVER, 0, false));
		$player->getEffects()->add(new EffectInstance(VanillaEffects::RESISTANCE(), self::FOREVER, 0, false));
	}

	public static function sendBedfightKit(Player $player, Color $teamColor) : void {
		self::clear($player);
		$player->setGamemode(GameMode::SURVIVAL);
		$inv = $player->getInventory();
		$inv->setItem(0, VanillaItems::STONE_SWORD());
		$inv->setItem(1, VanillaBlocks::WOOL()->asItem()->setCount(64));
		$inv->setItem(2, VanillaItems::STONE_PICKAXE());
		$inv->setItem(3, VanillaItems::STONE_AXE());
		$armor = [VanillaItems::LEATHER_CAP(), VanillaItems::LEATHER_TUNIC(), VanillaItems::LEATHER_PANTS(), VanillaItems::LEATHER_BOOTS()];
		foreach ($armor as $piece) {
			if ($piece instanceof Armor) {
				$piece->setCustomColor($teamColor);
			}
		}
		self::wear($player, $armor);
	}
}
