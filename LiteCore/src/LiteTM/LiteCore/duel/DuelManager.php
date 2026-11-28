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

namespace LiteTM\LiteCore\duel;

use LiteTM\LiteCore\AntiCrash;
use LiteTM\LiteCore\Kit;
use LiteTM\LiteCore\Main;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

/** Starts duels and is the single place where every duel ends (win, quit, error or shutdown). */
final class DuelManager {
	private array $duels = [];

	public function __construct(private Main $plugin) {}

	public function start(Player $player1, Player $player2, string $mode) : void {
		$arena = $this->plugin->getArenaManager()->create($mode);
		if ($arena === null) {
			foreach ([$player1, $player2] as $p) {
				$p->sendMessage(Main::prefix() . "§cFailed to create arena!");
				Kit::sendLobbyKit($p);
			}
			return;
		}
		$duel = match ($mode) {
			"sumo" => new SumoDuel($player1, $player2, $arena),
			"nodebuff" => new NodebuffDuel($player1, $player2, $arena),
			"midfight" => new MidfightDuel($player1, $player2, $arena),
			"boxing" => new BoxingDuel($player1, $player2, $arena),
			"bedfight" => new BedfightDuel($player1, $player2, $arena),
			default => null,
		};
		if ($duel === null) {
			$this->plugin->getArenaManager()->delete($arena["world"]);
			return;
		}
		$this->duels[$player1->getName()] = $duel;
		$this->duels[$player2->getName()] = $duel;
		AntiCrash::run("duel-start $mode", fn() => $duel->start(), fn() => $this->end($duel, null, null));
	}

	public function isInDuel(Player $player) : bool {
		return isset($this->duels[$player->getName()]);
	}

	public function getDuel(Player $player) : ?Duel {
		return $this->duels[$player->getName()] ?? null;
	}

	private function unique() : array {
		$list = [];
		foreach ($this->duels as $duel) {
			$list[spl_object_id($duel)] = $duel;
		}
		return array_values($list);
	}

	public function tick() : void {
		foreach ($this->unique() as $duel) {
			AntiCrash::run("duel-tick " . $duel->getMode(), fn() => $duel->tick(), fn() => $this->end($duel, null, null));
		}
	}

	public function end(Duel $duel, ?Player $winner, ?Player $loser) : void {
		if (!$duel->markEnded()) {
			return;
		}
		foreach ($duel->getPlayers() as $p) {
			if (($this->duels[$p->getName()] ?? null) === $duel) {
				unset($this->duels[$p->getName()]);
			}
		}
		$result = $winner !== null && $loser !== null
			? "\n" . TextFormat::RESET . "Winner: " . TextFormat::RED . $winner->getName() . "\n" . TextFormat::RESET . "Loser: " . TextFormat::RED . $loser->getName() . "\n"
			: Main::prefix() . "§cThe duel was cancelled.";
		foreach ($duel->getPlayers() as $p) {
			if ($p->isConnected()) {
				AntiCrash::run("duel-end lobby", fn() => Kit::toLobby($p));
				$p->sendMessage($result);
			}
		}
		$this->plugin->getArenaManager()->delete($duel->getWorld(), !$this->plugin->isEnabled());
	}

	public function forget(Player $player) : void {
		$duel = $this->getDuel($player);
		if ($duel !== null) {
			$this->end($duel, $duel->getOpponent($player), $player);
		}
	}

	public function endAll() : void {
		foreach ($this->unique() as $duel) {
			AntiCrash::run("duel-end-all", fn() => $this->end($duel, null, null));
		}
	}
}
