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

use pocketmine\math\Vector3;
use pocketmine\utils\Config;

/** Reads config.txt, arenas.txt and nicknames.txt (key=value text files) from plugin_data/LiteCore/. */
final class Settings {
	private static array $config = [];

	private static array $arenas = [];

	private static array $nicknames = [];

	public const MODES = ["sumo", "nodebuff", "midfight", "boxing", "bedfight"];

	public static function load(string $dir) : void {
		self::$config = (new Config($dir . "config.txt", Config::PROPERTIES))->getAll();
		self::$arenas = (new Config($dir . "arenas.txt", Config::PROPERTIES))->getAll();
		$file = $dir . "nicknames.txt";
		$lines = is_file($file) ? file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : false;
		self::$nicknames = array_values(array_filter(
			array_map("trim", $lines === false ? [] : $lines),
			fn(string $n) => $n !== "" && !str_starts_with($n, "#")
		));
	}

	public static function str(string $key, string $default) : string {
		$v = self::$config[$key] ?? null;
		return is_scalar($v) && (string) $v !== "" ? (string) $v : $default;
	}

	public static function int(string $key, int $default) : int {
		$v = self::$config[$key] ?? null;
		return is_int($v) ? $v : (is_numeric($v) ? (int) $v : $default);
	}

	public static function ffaWorlds() : array {
		return [
			Main::NODEBUFF_FFA => self::str("ffa-nodebuff", "ffa_nodebuff"),
			Main::SUMO_FFA => self::str("ffa-sumo", "ffa_sumo"),
			Main::BUILD_FFA => self::str("ffa-build", "ffa_build"),
			Main::MIDFIGHT_FFA => self::str("ffa-midfight", "ffa_midfight"),
		];
	}

	public static function ffaArenaOf(string $worldFolder) : ?string {
		$key = array_search($worldFolder, self::ffaWorlds(), true);
		return $key === false ? null : $key;
	}

	public static function nicknames() : array {
		return self::$nicknames;
	}

	public static function arenaWorld(string $mode) : ?string {
		$v = self::$arenas["$mode.world"] ?? null;
		return is_string($v) && $v !== "" ? $v : null;
	}

	public static function arenaPos(string $mode, string $key) : ?Vector3 {
		return self::parseVector((string) (self::$arenas["$mode.$key"] ?? ""));
	}

	public static function arenaVoidY(string $mode, int $default) : int {
		$v = self::$arenas["$mode.void-y"] ?? null;
		return is_numeric($v) ? (int) $v : $default;
	}

	public static function parseVector(string $text) : ?Vector3 {
		$parts = explode(":", $text);
		if (count($parts) !== 3 || !is_numeric($parts[0]) || !is_numeric($parts[1]) || !is_numeric($parts[2])) {
			return null;
		}
		return new Vector3((float) $parts[0], (float) $parts[1], (float) $parts[2]);
	}
}
