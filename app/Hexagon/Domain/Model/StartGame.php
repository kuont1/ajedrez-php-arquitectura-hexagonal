<?php

declare(strict_types=1);

namespace App\Hexagon\Application\UseCase;

use App\Hexagon\Domain\Model\GameMode;
use App\Hexagon\Domain\Model\Partida;

final class StartGame
{
    public function ejecutar(GameMode $modo): Partida
    {
        return Partida::nueva($modo);
    }
}