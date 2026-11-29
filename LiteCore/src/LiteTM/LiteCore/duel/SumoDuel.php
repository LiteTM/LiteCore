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

use LiteTM\LiteCore\Kit;
use LiteTM\LiteCore\Settings;
use pocketmine\player\Player;

/** Sumo: knock your opponent below the void height to win. */
final class SumoDuel extends Duel {
	public function getMode() : string {
		return "sumo";
	}

	protected function giveKit(Player $player) : void {
		Kit::sendSumoKit($player);
	}

	public function onMove(Player $player) : void {
		if ($this->canFight() && $player->getPosition()->getY() < Settings::arenaVoidY("sumo", 60)) {
			$this->lose($player);
		}
	}
}
