<?php

declare(strict_types=1);

namespace App\Hexagon\Domain\Model;

use InvalidArgumentException;

final class GameMode
{
    public function __construct(
        private readonly string $opcion

        )
    {
        $opciones_validas = ['solo', 'local','multijugador', 'aprendizaje','opciones'];
        if (!in_array($opcion, $opciones_validas, true))
        throw new InvalidArgumentException('Opcion no valida');
    }

    public function opcion(): string
    {
        return $this->opcion;
    }

}
