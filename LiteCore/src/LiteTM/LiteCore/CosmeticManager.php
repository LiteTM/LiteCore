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

use dktapps\pmforms\MenuForm;
use dktapps\pmforms\MenuOption;
use pocketmine\entity\Skin;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;

/** Cape shop and locker. Capes are 64x32 PNG files in plugin_data/LiteCore/capes/. */
final class CosmeticManager {
	private array $capes = [];

	public function __construct(private Main $plugin) {
		$dir = $plugin->getDataFolder() . "capes/";
		if (!is_dir($dir)) {
			mkdir($dir, 0777, true);
		}
		foreach (glob($dir . "*.png") ?: [] as $file) {
			$name = basename($file, ".png");
			if (preg_match('/^[A-Za-z0-9_ -]+$/', $name) === 1) {
				$this->capes[$name] = $file;
			} else {
				$plugin->getLogger()->warning("Skipping cape '$name': use only letters, numbers, space, _ and -");
			}
		}
	}

	public function getPrice(string $cape) : int {
		return Settings::int("cape-price-" . $cape, Settings::int("cape-price-default", 500));
	}

	public function sendMenu(Player $player) : void {
		$player->sendForm(new MenuForm(
			Main::THEME . "Cosmetics",
			TF::WHITE . "Browse the cape shop or equip a cape you own.",
			[new MenuOption(TF::WHITE . "Cape Shop"), new MenuOption(TF::WHITE . "Cape Locker")],
			function(Player $player, int $selected) : void {
				AntiCrash::run("cosmetic-menu", fn() => $selected === 0 ? $this->sendShop($player) : $this->sendLocker($player));
			}
		));
	}

	public function sendShop(Player $player) : void {
		$stats = $this->plugin->getStats();
		$owned = $stats->getOwnedCapes($player);
		$names = array_keys($this->capes);
		$options = [];
		foreach ($names as $cape) {
			$options[] = new MenuOption(TF::GOLD . $cape . "\n" . TF::GREEN . (in_array($cape, $owned, true) ? "You own this cape!" : "Price: " . $this->getPrice($cape) . " coins"));
		}
		$player->sendForm(new MenuForm(
			TF::BOLD . TF::WHITE . "Cape Shop",
			TF::WHITE . "Coins: " . $stats->getCoins($player) . (count($names) === 0 ? "\n" . TF::YELLOW . "No capes are available yet." : "\n" . TF::WHITE . "Select a cape to view its price."),
			$options,
			function(Player $player, int $selected) use ($names) : void {
				AntiCrash::run("cape-buy", fn() => isset($names[$selected]) ? $this->buy($player, $names[$selected]) : null);
			}
		));
	}

	private function buy(Player $player, string $cape) : void {
		$stats = $this->plugin->getStats();
		if (in_array($cape, $stats->getOwnedCapes($player), true)) {
			$player->sendMessage(TF::RED . "You already own this cape!");
			return;
		}
		if (!$stats->takeCoins($player, $this->getPrice($cape))) {
			$player->sendMessage(TF::RED . "You don't have enough coins to purchase this cape!");
			return;
		}
		$stats->addOwnedCape($player, $cape);
		$player->sendMessage(Main::prefix() . TF::GREEN . "Successfully purchased the " . $cape . " cape!");
	}

	public function sendLocker(Player $player) : void {
		$stats = $this->plugin->getStats();
		$owned = $stats->getOwnedCapes($player);
		$equipped = $stats->getEquippedCape($player);
		$options = [];
		foreach ($owned as $cape) {
			$options[] = new MenuOption(TF::GOLD . $cape . "\n" . ($equipped === $cape ? TF::GREEN . " Equipped" : TF::GRAY . "Click to equip"));
		}
		$player->sendForm(new MenuForm(
			TF::BOLD . TF::WHITE . "Cape Locker",
			count($owned) === 0 ? TF::YELLOW . "You don't own any capes yet." : TF::WHITE . "Select a cape to equip.",
			$options,
			function(Player $player, int $selected) use ($owned) : void {
				AntiCrash::run("cape-equip", fn() => isset($owned[$selected]) ? $this->equip($player, $owned[$selected]) : null);
			}
		));
	}

	public function equip(Player $player, string $cape, bool $silent = false) : void {
		if (!in_array($cape, $this->plugin->getStats()->getOwnedCapes($player), true)) {
			$player->sendMessage(Main::prefix() . TF::RED . "You don't own this cape!");
			return;
		}
		$path = $this->capes[$cape] ?? null;
		if ($path === null || !is_file($path)) {
			if (!$silent) {
				$player->sendMessage(Main::prefix() . TF::RED . "This cape doesn't exist!");
			}
			return;
		}
		$old = $player->getSkin();

		$player->setSkin(new Skin($old->getSkinId(), $old->getSkinData(), self::readPng($path), $old->getGeometryName(), $old->getGeometryData()));
		$player->sendSkin();
		$this->plugin->getStats()->setEquippedCape($player, $cape);
		if (!$silent) {
			$player->sendMessage(Main::prefix() . TF::GREEN . "Successfully equipped the " . $cape . " cape!");
		}
	}

	public function applySaved(Player $player) : void {
		$cape = $this->plugin->getStats()->getEquippedCape($player);
		if ($cape !== "") {
			$this->equip($player, $cape, true);
		}
	}

	private static function readPng(string $path) : string {
		if (!function_exists("imagecreatefrompng")) {
			throw new \RuntimeException("The PHP gd extension is required for capes");
		}
		$img = imagecreatefrompng($path);
		if ($img === false) {
			throw new \RuntimeException("Failed to load cape image $path");
		}
		$bytes = "";
		$width = imagesx($img);
		$height = imagesy($img);
		for ($y = 0; $y < $height; $y++) {
			for ($x = 0; $x < $width; $x++) {
				$color = imagecolorat($img, $x, $y);
				$bytes .= chr(($color >> 16) & 0xff) . chr(($color >> 8) & 0xff) . chr($color & 0xff) . chr(((~($color >> 24)) << 1) & 0xff);
			}
		}
		return $bytes;
	}
}
