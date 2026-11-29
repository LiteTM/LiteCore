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
use LiteTM\LiteCore\Main;
use LiteTM\LiteCore\SafeTeleport;
use LiteTM\LiteCore\Settings;
use pocketmine\block\Block;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\TextFormat;
use pocketmine\world\Position;
use pocketmine\world\World;

/** One running duel: 5 second frozen countdown, the fight, then lose() hands the result to DuelManager::end(). */
abstract class Duel {
	private const COUNTDOWN = 5;

	protected int $countdown = self::COUNTDOWN;
	protected bool $fighting = false;
	protected bool $ending = false;
	private bool $ended = false;

	public function __construct(protected Player $player1, protected Player $player2, protected array $arena) {}

	abstract public function getMode() : string;

	abstract protected function giveKit(Player $player) : void;

	public function getWorld() : World {
		return $this->arena["world"];
	}

	public function getPlayers() : array {
		return [$this->player1, $this->player2];
	}

	public function getOpponent(Player $player) : Player {
		return $player === $this->player1 ? $this->player2 : $this->player1;
	}

	protected function getSpawn(Player $player) : Position {
		return $player === $this->player1 ? $this->arena["spawn1"] : $this->arena["spawn2"];
	}

	public function canFight() : bool {
		return $this->fighting && !$this->ending;
	}

	public function markEnded() : bool {
		if ($this->ended) {
			return false;
		}
		$this->ended = $this->ending = true;
		return true;
	}

	public function start() : void {
		$name = ucfirst($this->getMode());
		foreach ($this->getPlayers() as $p) {
			// kit first: giving a kit clears effects, which would cut the blindness fade short
			$p->setGamemode(GameMode::SURVIVAL);
			$p->getHungerManager()->setFood(20);
			$this->giveKit($p);
			$p->setNoClientPredictions(true);
			if (!SafeTeleport::to($p, $this->getSpawn($p))) {
				throw new \RuntimeException("Spawn of the $name arena is not safe"); // DuelManager cancels the duel
			}
			$p->sendMessage(Main::prefix() . TextFormat::colorize("&7Found a $name Duel Match against &c" . $this->getOpponent($p)->getName()));
		}
	}

	public function tick() : void {
		if ($this->ending) {
			return;
		}
		if ($this->countdown > 0) {
			foreach ($this->getPlayers() as $p) {
				$p->sendTitle(TextFormat::RED . $this->countdown);
			}
			$this->countdown--;
			return;
		}
		if (!$this->fighting) {
			$this->fighting = true;
			foreach ($this->getPlayers() as $p) {
				$p->setNoClientPredictions(false);
				$p->sendTitle(TextFormat::GREEN . "FIGHT!");
			}
			$this->onFight();
		}
	}

	protected function onFight() : void {}

	public function lose(Player $loser, string $winTitle = "You Won!", string $loseTitle = "You Lost!", int $delayTicks = 20) : void {
		if ($this->ending) {
			return;
		}
		$this->ending = true;
		$winner = $this->getOpponent($loser);
		$loser->setGamemode(GameMode::SPECTATOR);
		$winner->sendTitle(TextFormat::GREEN . $winTitle);
		$loser->sendTitle(TextFormat::RED . $loseTitle);
		Main::getInstance()->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($winner, $loser) : void {
			AntiCrash::run("duel-finish", fn() => Main::getInstance()->getDuelManager()->end($this, $winner, $loser));
		}), $delayTicks);
	}

	public function onDamage(EntityDamageEvent $event, Player $victim, ?Player $attacker) : void {
		if (!$this->canFight()) {
			$event->cancel();
			return;
		}
		if ($victim->getHealth() <= $event->getFinalDamage() + 1) {
			$event->cancel();
			$this->lose($victim);
		}
	}

	public function onMove(Player $player) : void {}

	public function onBlockPlace(BlockPlaceEvent $event, Player $player) : void {
		$event->cancel();
	}

	public function onBlockBreak(BlockBreakEvent $event, Player $player, Block $block) : void {
		$event->cancel();
	}

	public function getScoreLines(Player $viewer) : array {
		$opponent = $this->getOpponent($viewer);
		return [
			"§r§8",
			" §rYour Ping: §9" . $viewer->getNetworkSession()->getPing(),
			" §rTheir Ping: §c" . ($opponent->isConnected() ? $opponent->getNetworkSession()->getPing() : "N/A"),
			"§r ",
			"§7 " . Settings::str("server-ip", "play.yourserver.net"),
		];
	}
}
