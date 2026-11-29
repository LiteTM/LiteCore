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

use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;
use pocketmine\scheduler\ClosureTask;
use pocketmine\utils\TextFormat;
use pocketmine\world\Position;
use pocketmine\world\World;

/**
 * Every LiteCore teleport goes through here.
 *
 * - Unsafe target (world not loaded, no safe spawn, outside the build height): the player gets an
 *   error message and stays where they are, instead of the server crashing.
 * - Moving to another world: 1 second of blindness (a fade to black), then the teleport.
 * - scan() runs every second and moves players out of broken or void positions.
 */
final class SafeTeleport {
	public const TRANSITION_TICKS = 20;

	/** @var array<string, int> player name => id of their pending teleport (a newer one replaces it) */
	private static array $pending = [];
	private static int $nextId = 0;

	/** A safe spawn in $world, or null if the world is missing, unloaded or has no safe spot. */
	public static function spawnOf(?World $world) : ?Position {
		if ($world === null || !$world->isLoaded()) {
			return null;
		}
		try {
			return $world->getSafeSpawn();
		} catch (\Throwable $e) {
			AntiCrash::report("safe spawn of " . $world->getFolderName(), $e);
			return null;
		}
	}

	public static function lobbySpawn() : ?Position {
		return self::spawnOf(Main::getInstance()->getServer()->getWorldManager()->getDefaultWorld());
	}

	public static function isSafe(?Position $target) : bool {
		return $target !== null && $target->isValid() && $target->y > World::Y_MIN && $target->y < World::Y_MAX;
	}

	/** True while the player is fading out to another world (they cannot be hurt then). */
	public static function isMoving(Player $player) : bool {
		return isset(self::$pending[$player->getName()]);
	}

	/**
	 * Teleports $player to $target and then runs $onArrive.
	 * Returns false (and tells the player) if the target is not safe.
	 */
	public static function to(Player $player, ?Position $target, ?\Closure $onArrive = null) : bool {
		if (!self::isSafe($target)) {
			$player->sendMessage(Main::prefix() . TextFormat::RED . "That place is not available right now, try again later.");
			return false;
		}
		$name = $player->getName();
		$plugin = Main::getInstance();
		$sameWorld = $player->getWorld() === $target->getWorld();
		if ($sameWorld || !$plugin->isEnabled()) {
			unset(self::$pending[$name]);
			self::arrive($player, $target, $onArrive);
			return true;
		}

		$id = ++self::$nextId;
		self::$pending[$name] = $id;
		$player->getEffects()->add(new EffectInstance(VanillaEffects::BLINDNESS(), self::TRANSITION_TICKS + 10, 0, false));
		$plugin->getScheduler()->scheduleDelayedTask(new ClosureTask(function() use ($player, $target, $onArrive, $name, $id) : void {
			if ((self::$pending[$name] ?? null) !== $id) {
				return; // a newer teleport replaced this one
			}
			unset(self::$pending[$name]);
			if (!$player->isConnected()) {
				return;
			}
			// the target world may have been unloaded during the fade
			$safeTarget = self::isSafe($target) ? $target : self::lobbySpawn();
			if ($safeTarget === null) {
				$player->sendMessage(Main::prefix() . TextFormat::RED . "That place is not available right now, try again later.");
				return;
			}
			AntiCrash::run("teleport $name", fn() => self::arrive($player, $safeTarget, $onArrive), fn() => AntiCrash::rescue($player));
		}), self::TRANSITION_TICKS);
		return true;
	}

	private static function arrive(Player $player, Position $target, ?\Closure $onArrive) : void {
		$player->teleport($target);
		$player->getEffects()->remove(VanillaEffects::BLINDNESS());
		if ($onArrive !== null) {
			$onArrive();
		}
	}

	/** Safety scanner, every second: rescues players in an unloaded world or below the world. */
	public static function scan(Player $player) : void {
		if (self::isMoving($player) || Main::getInstance()->getDuelManager()->isInDuel($player)) {
			return; // duels handle their own void and deaths
		}
		$pos = $player->getPosition();
		if (!$pos->isValid() || $pos->y < World::Y_MIN - 5) {
			Kit::toLobby($player);
			$player->sendMessage(Main::prefix() . TextFormat::YELLOW . "You were moved to safety.");
		}
	}
}
