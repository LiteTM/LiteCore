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

use LiteTM\LiteCore\commands\DuelCommand;
use LiteTM\LiteCore\commands\FlyCommand;
use LiteTM\LiteCore\commands\LobbyCommand;
use LiteTM\LiteCore\commands\NickCommand;
use LiteTM\LiteCore\commands\PingCommand;
use LiteTM\LiteCore\duel\ArenaManager;
use LiteTM\LiteCore\duel\DuelManager;
use LiteTM\LiteCore\duel\QueueManager;
use LiteTM\LiteCore\listener\DuelListener;
use LiteTM\LiteCore\listener\PlayerListener;
use pocketmine\plugin\DisablePluginException;
use pocketmine\plugin\PluginBase;
use pocketmine\utils\SingletonTrait;
use pocketmine\utils\TextFormat;

/** Plugin entry point: loads the text files, starts the managers, listeners, commands and the 1-second clock. */
final class Main extends PluginBase {
	use SingletonTrait;

	public const THEME = TextFormat::RED;
	public const THEME2 = TextFormat::WHITE;
	public const DISCLAIMER = "LiteCore is free and open source software, made by LiteTM (LiteTeam). Author: PhrqndyDevs.";

	public const LOBBY = "Lobby";
	public const NODEBUFF_FFA = "NodebuffFFA";
	public const SUMO_FFA = "SumoFFA";
	public const BUILD_FFA = "BuildFFA";
	public const MIDFIGHT_FFA = "MidfightFFA";

	private StatsManager $stats;
	private CosmeticManager $cosmetics;
	private ArenaManager $arenaManager;
	private DuelManager $duelManager;
	private QueueManager $queueManager;
	private PlayerListener $playerListener;

	protected function onLoad() : void {
		self::setInstance($this);
	}

	protected function onEnable() : void {
		AntiCrash::init($this);
		try {
			foreach (["config.txt", "arenas.txt", "nicknames.txt"] as $file) {
				$this->saveResource($file);
			}
			Settings::load($this->getDataFolder());

			$this->stats = new StatsManager($this->getDataFolder());
			$this->cosmetics = new CosmeticManager($this);
			$this->arenaManager = new ArenaManager($this);
			$this->duelManager = new DuelManager($this);
			$this->queueManager = new QueueManager($this);

			// startup safety scan: warn about worlds players could not be sent to
			$worlds = $this->getServer()->getWorldManager();
			if (SafeTeleport::lobbySpawn() === null) {
				$this->getLogger()->warning("The lobby (default world) has no safe spawn. Players will stay where they are instead of being teleported.");
			}
			foreach (Settings::ffaWorlds() as $world) {
				if (!$worlds->loadWorld($world)) {
					$this->getLogger()->warning("FFA world '$world' could not be loaded (missing folder?). That FFA mode will be unavailable.");
				} elseif (SafeTeleport::spawnOf($worlds->getWorldByName($world)) === null) {
					$this->getLogger()->warning("FFA world '$world' has no safe spawn. That FFA mode will be unavailable.");
				}
			}

			$this->playerListener = new PlayerListener($this);
			AntiCrash::listen($this->playerListener);
			AntiCrash::listen(new DuelListener($this));

			$this->getServer()->getCommandMap()->registerAll("litecore", [
				new LobbyCommand($this),
				new PingCommand($this),
				new DuelCommand($this),
				new FlyCommand($this),
				new NickCommand($this),
			]);
			$map = $this->getServer()->getCommandMap();
			foreach (["kill", "ver", "me"] as $name) {
				$cmd = $map->getCommand($name);
				if ($cmd !== null) {
					$map->unregister($cmd);
				}
			}

			$this->startClock();
			RankHook::registerTags();
			$this->getLogger()->info(TextFormat::AQUA . self::DISCLAIMER);
		} catch (\Throwable $e) {
			AntiCrash::report("onEnable", $e);
			throw new DisablePluginException("LiteCore failed to start, see plugin_data/LiteCore/crash-log.txt");
		}
	}

	private function startClock() : void {
		$scheduler = $this->getScheduler();
		$scheduler->scheduleRepeatingTask(AntiCrash::task("second-clock", function() : void {
			$this->duelManager->tick();
			foreach ($this->getServer()->getOnlinePlayers() as $player) {
				AntiCrash::run("player-tick " . $player->getName(), function() use ($player) : void {
					SafeTeleport::scan($player);
					PlayerData::tickCombat($player);
					PlayerData::tickPearl($player);
					Scoreboard::update($player);
					RankHook::updateNameTag($player);
					$player->setScoreTag("§c" . $player->getNetworkSession()->getPing() . " §rMS§8 |§c " . PlayerData::getCps($player) . " §rCPS");
				});
			}
		}), 20);
		$dayCycle = AntiCrash::task("day-cycle", function() : void {
			foreach ($this->getServer()->getWorldManager()->getWorlds() as $world) {
				$world->setTime(1000);
				$world->stopTime();
			}
		});
		$scheduler->scheduleDelayedRepeatingTask($dayCycle, 20, 1200);
	}

	protected function onDisable() : void {
		if (isset($this->duelManager)) {
			AntiCrash::run("disable-duels", fn() => $this->duelManager->endAll());
		}
		if (isset($this->stats)) {
			AntiCrash::run("disable-stats", fn() => $this->stats->saveAll());
		}
	}

	public function getStats() : StatsManager { return $this->stats; }

	public function getCosmetics() : CosmeticManager { return $this->cosmetics; }

	public function getArenaManager() : ArenaManager { return $this->arenaManager; }

	public function getDuelManager() : DuelManager { return $this->duelManager; }

	public function getQueueManager() : QueueManager { return $this->queueManager; }

	public static function prefix() : string {
		return self::THEME . Settings::str("server-name", "LiteCore") . self::THEME2 . " » ";
	}

	public static function getWorldCount(string $world) : int {
		$w = self::getInstance()->getServer()->getWorldManager()->getWorldByName($world);
		return $w === null ? 0 : count($w->getPlayers());
	}
}
