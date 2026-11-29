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

use dktapps\pmforms\FormIcon;
use dktapps\pmforms\MenuForm;
use dktapps\pmforms\MenuOption;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

/** The FFA and duel menus opened from the lobby hotbar. */
final class Forms {
	private const FFA_ICONS = [
		Main::NODEBUFF_FFA => [TextFormat::WHITE . "Nodebuff", "textures/items/potion_bottle_splash_heal.png"],
		Main::SUMO_FFA => [TextFormat::WHITE . "Sumo", "textures/items/lead.png"],
		Main::BUILD_FFA => [TextFormat::WHITE . "Build", "textures/blocks/sandstone_bottom.png"],
		Main::MIDFIGHT_FFA => [TextFormat::WHITE . "Midfight", "textures/items/diamond_chestplate.png"],
	];

	private const DUEL_ICONS = [
		"sumo" => [TextFormat::WHITE . "Sumo", "textures/items/lead.png"],
		"nodebuff" => [TextFormat::WHITE . "Nodebuff", "textures/items/potion_bottle_splash_heal.png"],
		"midfight" => [TextFormat::WHITE . "Midfight", "textures/items/gold_sword.png"],
		"boxing" => [TextFormat::WHITE . "Boxing", "textures/items/diamond_chestplate.png"],
		"bedfight" => [TextFormat::WHITE . "Bedfight", "textures/items/bed_red.png"],
	];

	public static function sendFfa(Player $player) : void {
		$arenas = array_keys(self::FFA_ICONS);
		$worlds = Settings::ffaWorlds();
		$options = [];
		foreach (self::FFA_ICONS as $arena => [$label, $icon]) {
			$options[] = new MenuOption($label . "\n" . TextFormat::WHITE . Main::getWorldCount($worlds[$arena]) . " playing", new FormIcon($icon, FormIcon::IMAGE_TYPE_PATH));
		}
		$player->sendForm(new MenuForm(
			Main::THEME . "Free for All",
			TextFormat::WHITE . "Choose an arena and jump into a practice match.",
			$options,
			function(Player $player, int $selected) use ($arenas) : void {
				AntiCrash::run("ffa-form", fn() => isset($arenas[$selected]) ? self::joinFfa($player, $arenas[$selected]) : null, fn() => AntiCrash::rescue($player));
			}
		));
	}

	public static function joinFfa(Player $player, string $arena) : void {
		$main = Main::getInstance();
		if ($main->getDuelManager()->isInDuel($player) || $main->getQueueManager()->isInQueue($player)) {
			$player->sendMessage(Main::prefix() . TextFormat::YELLOW . "Leave your duel or queue first!");
			return;
		}
		$world = $main->getServer()->getWorldManager()->getWorldByName(Settings::ffaWorlds()[$arena]);
		$spawn = SafeTeleport::spawnOf($world);
		if ($spawn === null) {
			$player->sendMessage(Main::prefix() . TextFormat::RED . "This FFA arena is not available right now.");
			return;
		}
		SafeTeleport::to($player, $spawn, function() use ($player, $arena) : void {
			PlayerData::setArena($player, $arena);
			Kit::sendFfaKit($player, $arena);
			$player->setGamemode(GameMode::SURVIVAL);
		});
	}

	public static function sendDuels(Player $player) : void {
		$queue = Main::getInstance()->getQueueManager();
		$modes = array_keys(self::DUEL_ICONS);
		$options = [];
		foreach (self::DUEL_ICONS as $mode => [$label, $icon]) {
			$options[] = new MenuOption($label . "\n" . TextFormat::WHITE . "Queued: " . $queue->getCount($mode), new FormIcon($icon, FormIcon::IMAGE_TYPE_PATH));
		}
		$player->sendForm(new MenuForm(
			Main::THEME . "Unranked Duels",
			TextFormat::WHITE . "Choose a mode to join its matchmaking queue.",
			$options,
			function(Player $player, int $selected) use ($modes) : void {
				AntiCrash::run("duel-form", fn() => isset($modes[$selected]) ? Main::getInstance()->getQueueManager()->join($player, $modes[$selected]) : null, fn() => AntiCrash::rescue($player));
			}
		));
	}
}
