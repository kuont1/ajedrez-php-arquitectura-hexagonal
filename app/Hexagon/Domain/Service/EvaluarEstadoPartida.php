<?php

declare(strict_types=1);

namespace App\Hexagon\Domain\Service;

use App\Hexagon\Domain\Model\Casilla;
use App\Hexagon\Domain\Model\Partida;

final class EvaluarEstadoPartida
{
    private const COLUMNAS = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];

    public function __construct(
        private readonly ValidarMovimiento $validador
    ) {}

    /**
     * Devuelve 'en_curso', 'jaque_mate' o 'tablas' para el jugador cuyo turno acaba de empezar.
     */
    public function evaluar(Partida $partida): string
    {
        $turno = $partida->turnoActual();
        $tablero = $partida->tablero();
        $casillaAlPaso = $partida->casillaAlPaso();

        if ($this->tieneAlMenosUnMovimientoLegal($partida, $turno, $casillaAlPaso)) {
            return 'en_curso';
        }

        if ($this->validador->reyEstaEnJaque($tablero, $turno)) {
            return 'jaque_mate';
        }

        return 'tablas';
    }

    private function tieneAlMenosUnMovimientoLegal(
        Partida $partida,
        string $colorTurno,
        ?Casilla $casillaAlPaso
    ): bool {
        $tablero = $partida->tablero();

        foreach (self::COLUMNAS as $colOrigen) {
            for ($filaOrigen = 1; $filaOrigen <= 8; $filaOrigen++) {
                $origen = new Casilla($colOrigen, $filaOrigen);
                $pieza = $tablero->piezaEn($origen);

                if ($pieza === null || $pieza->color() !== $colorTurno) {
                    continue;
                }

                foreach (self::COLUMNAS as $colDestino) {
                    for ($filaDestino = 1; $filaDestino <= 8; $filaDestino++) {
                        $destino = new Casilla($colDestino, $filaDestino);
                        if ($this->validador->esValido($tablero, $origen, $destino, $casillaAlPaso, $partida)) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }
}