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

use pocketmine\network\mcpe\protocol\RemoveObjectivePacket;
use pocketmine\network\mcpe\protocol\SetDisplayObjectivePacket;
use pocketmine\network\mcpe\protocol\SetScorePacket;
use pocketmine\network\mcpe\protocol\types\ScorePacketEntry;
use pocketmine\network\mcpe\protocol\types\ScorePacketEntryAction;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

/** The sidebar for the lobby, FFA and duels, redrawn every second. */
final class Scoreboard {
	private const OBJECTIVE = "litecore";

	public static function update(Player $player) : void {
		if (!$player->isConnected()) {
			return;
		}
		$duel = Main::getInstance()->getDuelManager()->getDuel($player);
		$lines = $duel !== null ? $duel->getScoreLines($player) : match (PlayerData::getArena($player)) {
			Main::NODEBUFF_FFA, Main::SUMO_FFA, Main::BUILD_FFA, Main::MIDFIGHT_FFA => self::ffaLines($player),
			default => self::lobbyLines($player),
		};
		self::show($player, Main::THEME . TextFormat::BOLD . Settings::str("server-name", "LiteCore"), $lines);
	}

	private static function lobbyLines(Player $player) : array {
		$main = Main::getInstance();
		$stats = $main->getStats();
		$playing = 0;
		foreach (Settings::ffaWorlds() as $world) {
			$playing += Main::getWorldCount($world);
		}
		return [
			"§r§8",
			"§rRank: " . TextFormat::GREEN . RankHook::rankName($player),
			"§rKDR: " . TextFormat::GREEN . number_format($stats->getKdr($player), 2),
			"§rElo: " . TextFormat::GREEN . $stats->getElo($player),
			"§r   ",
			"§rIn-Fight: " . TextFormat::GREEN . $playing,
			"§rIn-Queue: " . TextFormat::GREEN . $main->getQueueManager()->getTotal(),
			"§r   ",
			"§7 " . Settings::str("server-ip", "play.yourserver.net"),
		];
	}

	private static function ffaLines(Player $player) : array {
		$stats = Main::getInstance()->getStats();
		return [
			"§r§8",
			"§r Kills: " . Main::THEME . $stats->getKills($player),
			"§r Deaths: " . Main::THEME . $stats->getDeaths($player),
			"§r Combat: " . Main::THEME . PlayerData::getCombatTimer($player),
			"§r ",
			"§7 " . Settings::str("server-ip", "play.yourserver.net"),
		];
	}

	public static function show(Player $player, string $title, array $lines) : void {
		$session = $player->getNetworkSession();
		$session->sendDataPacket(RemoveObjectivePacket::create(self::OBJECTIVE));
		$session->sendDataPacket(SetDisplayObjectivePacket::create(
			SetDisplayObjectivePacket::DISPLAY_SLOT_SIDEBAR, self::OBJECTIVE, $title, "dummy",
			SetDisplayObjectivePacket::SORT_ORDER_ASCENDING
		));
		$entries = [];
		foreach (array_slice(array_values($lines), 0, 15) as $i => $text) {
			$entry = new ScorePacketEntry();
			$entry->scoreboardId = $i + 1;
			$entry->objectiveName = self::OBJECTIVE;
			$entry->score = $i + 1;
			$entry->action = ScorePacketEntryAction::CHANGE_FAKE_PLAYER;
			$entry->actorUniqueId = null;

			$entry->customName = $text . str_repeat(TextFormat::RESET, $i);
			$entries[] = $entry;
		}
		$session->sendDataPacket(SetScorePacket::create($entries));
	}
}
