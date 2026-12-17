<?php

declare(strict_types=1);

namespace App\Hexagon\Domain\Service;

use App\Hexagon\Domain\Model\Casilla;
use App\Hexagon\Domain\Model\Partida;
use App\Hexagon\Domain\Model\Pieza;
use App\Hexagon\Domain\Model\Tablero;

final class ValidarMovimiento
{
    private const COLUMNAS = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];

    public function esValido(
        Tablero $tablero,
        Casilla $origen,
        Casilla $destino,
        ?Casilla $casillaAlPaso = null,
        ?Partida $partida = null
    ): bool {
        if ($origen->esIgualA($destino)) {
            return false;
        }

        $pieza = $tablero->piezaEn($origen);
        if ($pieza === null) {
            return false;
        }

        $piezaDestino = $tablero->piezaEn($destino);
        if ($piezaDestino !== null && $pieza->esDelMismoColor($piezaDestino)) {
            return false;
        }

        if (!$this->cumpleReglaPieza($tablero, $pieza, $origen, $destino, $casillaAlPaso, $partida)) {
            return false;
        }

        // Un movimiento es ilegal si deja al propio rey en jaque
        if ($this->dejaAlReyEnJaque($tablero, $pieza, $origen, $destino, $casillaAlPaso)) {
            return false;
        }

        return true;
    }

    public function reyEstaEnJaque(Tablero $tablero, string $colorRey): bool
    {
        $casillaRey = $this->buscarRey($tablero, $colorRey);
        if ($casillaRey === null) {
            return false;
        }

        $colorRival = $colorRey === 'blanco' ? 'negro' : 'blanco';
        return $this->casillaAtacadaPor($tablero, $casillaRey, $colorRival);
    }

    public function casillaAtacadaPor(Tablero $tablero, Casilla $objetivo, string $colorAtacante): bool
    {
        foreach (self::COLUMNAS as $col) {
            for ($fila = 1; $fila <= 8; $fila++) {
                $casilla = new Casilla($col, $fila);
                $pieza = $tablero->piezaEn($casilla);

                if ($pieza === null || $pieza->color() !== $colorAtacante) {
                    continue;
                }

                if ($this->atacaCasilla($tablero, $pieza, $casilla, $objetivo)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function cumpleReglaPieza(
        Tablero $tablero,
        Pieza $pieza,
        Casilla $origen,
        Casilla $destino,
        ?Casilla $casillaAlPaso,
        ?Partida $partida
    ): bool {
        return match ($pieza->nombre()) {
            'peon'    => $this->esMovimientoPeonValido($tablero, $pieza, $origen, $destino, $casillaAlPaso),
            'torre'   => $this->esMovimientoRectoValido($tablero, $origen, $destino),
            'alfil'   => $this->esMovimientoDiagonalValido($tablero, $origen, $destino),
            'dama'    => $this->esMovimientoRectoValido($tablero, $origen, $destino)
                         || $this->esMovimientoDiagonalValido($tablero, $origen, $destino),
            'caballo' => $this->esMovimientoCaballoValido($origen, $destino),
            'rey'     => $this->esMovimientoReyValido($tablero, $pieza, $origen, $destino, $partida),
            default   => false,
        };
    }

    private function atacaCasilla(Tablero $tablero, Pieza $pieza, Casilla $origen, Casilla $objetivo): bool
    {
        if ($origen->esIgualA($objetivo)) {
            return false;
        }

        $deltaCol = $this->indiceColumna($objetivo->columna()) - $this->indiceColumna($origen->columna());
        $deltaFila = $objetivo->fila() - $origen->fila();

        return match ($pieza->nombre()) {
            'peon' => abs($deltaCol) === 1
                      && $deltaFila === ($pieza->esBlanca() ? 1 : -1),
            'torre' => $this->esMovimientoRectoValido($tablero, $origen, $objetivo),
            'alfil' => $this->esMovimientoDiagonalValido($tablero, $origen, $objetivo),
            'dama'  => $this->esMovimientoRectoValido($tablero, $origen, $objetivo)
                       || $this->esMovimientoDiagonalValido($tablero, $origen, $objetivo),
            'caballo' => $this->esMovimientoCaballoValido($origen, $objetivo),
            'rey'   => max(abs($deltaCol), abs($deltaFila)) === 1,
            default => false,
        };
    }

    private function esMovimientoPeonValido(
        Tablero $tablero,
        Pieza $pieza,
        Casilla $origen,
        Casilla $destino,
        ?Casilla $casillaAlPaso
    ): bool {
        $direccion = $pieza->esBlanca() ? 1 : -1;
        $filaInicial = $pieza->esBlanca() ? 2 : 7;

        $colOrigen = $this->indiceColumna($origen->columna());
        $colDestino = $this->indiceColumna($destino->columna());
        $deltaCol = $colDestino - $colOrigen;
        $deltaFila = $destino->fila() - $origen->fila();

        // Avance recto de 1 casilla
        if ($deltaCol === 0 && $deltaFila === $direccion) {
            return $tablero->estaVacia($destino);
        }

        // Avance inicial de 2 casillas
        if ($deltaCol === 0 && $origen->fila() === $filaInicial && $deltaFila === 2 * $direccion) {
            $casillaIntermedia = new Casilla($origen->columna(), $origen->fila() + $direccion);
            return $tablero->estaVacia($casillaIntermedia) && $tablero->estaVacia($destino);
        }

        // Captura diagonal normal o al paso (en passant)
        if (abs($deltaCol) === 1 && $deltaFila === $direccion) {
            $piezaDestino = $tablero->piezaEn($destino);
            if ($piezaDestino !== null && !$pieza->esDelMismoColor($piezaDestino)) {
                return true;
            }

            if (
                $casillaAlPaso !== null
                && $destino->esIgualA($casillaAlPaso)
                && $tablero->estaVacia($destino)
            ) {
                $peonAlPaso = $tablero->piezaEn(new Casilla($destino->columna(), $origen->fila()));
                return $peonAlPaso !== null && $peonAlPaso->nombre() === 'peon' && !$pieza->esDelMismoColor($peonAlPaso);
            }
        }

        return false;
    }

    private function esMovimientoCaballoValido(Casilla $origen, Casilla $destino): bool
    {
        $deltaCol = abs($this->indiceColumna($destino->columna()) - $this->indiceColumna($origen->columna()));
        $deltaFila = abs($destino->fila() - $origen->fila());

        return ($deltaCol === 1 && $deltaFila === 2) || ($deltaCol === 2 && $deltaFila === 1);
    }

    private function esMovimientoRectoValido(Tablero $tablero, Casilla $origen, Casilla $destino): bool
    {
        $colOrigen = $this->indiceColumna($origen->columna());
        $colDestino = $this->indiceColumna($destino->columna());
        $filaOrigen = $origen->fila();
        $filaDestino = $destino->fila();

        if ($colOrigen !== $colDestino && $filaOrigen !== $filaDestino) {
            return false;
        }

        $pasoCol = $colDestino <=> $colOrigen;
        $pasoFila = $filaDestino <=> $filaOrigen;

        $actualCol = $colOrigen + $pasoCol;
        $actualFila = $filaOrigen + $pasoFila;

        while ($actualCol !== $colDestino || $actualFila !== $filaDestino) {
            if (!$tablero->estaVacia(new Casilla(self::COLUMNAS[$actualCol], $actualFila))) {
                return false;
            }
            $actualCol += $pasoCol;
            $actualFila += $pasoFila;
        }

        return true;
    }

    private function esMovimientoDiagonalValido(Tablero $tablero, Casilla $origen, Casilla $destino): bool
    {
        $colOrigen = $this->indiceColumna($origen->columna());
        $colDestino = $this->indiceColumna($destino->columna());
        $filaOrigen = $origen->fila();
        $filaDestino = $destino->fila();

        $deltaCol = $colDestino - $colOrigen;
        $deltaFila = $filaDestino - $filaOrigen;

        if (abs($deltaCol) !== abs($deltaFila) || $deltaCol === 0) {
            return false;
        }

        $pasoCol = $deltaCol > 0 ? 1 : -1;
        $pasoFila = $deltaFila > 0 ? 1 : -1;

        $actualCol = $colOrigen + $pasoCol;
        $actualFila = $filaOrigen + $pasoFila;

        while ($actualCol !== $colDestino && $actualFila !== $filaDestino) {
            if (!$tablero->estaVacia(new Casilla(self::COLUMNAS[$actualCol], $actualFila))) {
                return false;
            }
            $actualCol += $pasoCol;
            $actualFila += $pasoFila;
        }

        return true;
    }

    private function esMovimientoReyValido(
        Tablero $tablero,
        Pieza $pieza,
        Casilla $origen,
        Casilla $destino,
        ?Partida $partida
    ): bool {
        $colOrigen = $this->indiceColumna($origen->columna());
        $colDestino = $this->indiceColumna($destino->columna());
        $deltaCol = $colDestino - $colOrigen;
        $deltaFila = $destino->fila() - $origen->fila();

        // Movimiento normal de 1 casilla en cualquier dirección
        if (max(abs($deltaCol), abs($deltaFila)) === 1) {
            return true;
        }

        // Enroque: 2 casillas en horizontal desde fila 1 (blanco) o fila 8 (negro)
        if ($deltaFila === 0 && abs($deltaCol) === 2) {
            return $this->esEnroqueValido($tablero, $pieza, $origen, $destino, $deltaCol > 0, $partida);
        }

        return false;
    }

    private function esEnroqueValido(
        Tablero $tablero,
        Pieza $rey,
        Casilla $origen,
        Casilla $destino,
        bool $esCorto,
        ?Partida $partida
    ): bool {
        $filaEsperada = $rey->esBlanca() ? 1 : 8;
        if ($origen->fila() !== $filaEsperada || $origen->columna() !== 'e' || $destino->fila() !== $filaEsperada) {
            return false;
        }

        $color = $rey->color();
        $colorRival = $rey->esBlanca() ? 'negro' : 'blanco';

        if ($partida !== null) {
            $habilitado = $esCorto ? $partida->puedeEnrocarCorto($color) : $partida->puedeEnrocarLargo($color);
            if (!$habilitado) {
                return false;
            }
        }

        $columnaTorre = $esCorto ? 'h' : 'a';
        $torre = $tablero->piezaEn(new Casilla($columnaTorre, $filaEsperada));
        if ($torre === null || $torre->nombre() !== 'torre' || !$torre->esDelMismoColor($rey)) {
            return false;
        }

        // Casillas intermedias entre rey y torre deben estar vacías
        $columnasEntre = $esCorto ? ['f', 'g'] : ['b', 'c', 'd'];
        foreach ($columnasEntre as $col) {
            if (!$tablero->estaVacia(new Casilla($col, $filaEsperada))) {
                return false;
            }
        }

        // El rey no puede estar en jaque ni pasar por casillas atacadas
        $columnasPasoRey = $esCorto ? ['e', 'f', 'g'] : ['e', 'd', 'c'];
        foreach ($columnasPasoRey as $col) {
            if ($this->casillaAtacadaPor($tablero, new Casilla($col, $filaEsperada), $colorRival)) {
                return false;
            }
        }

        return true;
    }

    private function dejaAlReyEnJaque(
        Tablero $tablero,
        Pieza $pieza,
        Casilla $origen,
        Casilla $destino,
        ?Casilla $casillaAlPaso
    ): bool {
        $simulado = $this->clonarTablero($tablero);

        // Si es captura al paso, quitar también el peón capturado en el tablero simulado
        if (
            $pieza->nombre() === 'peon'
            && $casillaAlPaso !== null
            && $destino->esIgualA($casillaAlPaso)
            && $simulado->estaVacia($destino)
        ) {
            $simulado->quitarPieza(new Casilla($destino->columna(), $origen->fila()));
        }

        $simulado->quitarPieza($origen);
        $simulado->colocarPieza($destino, $pieza);

        return $this->reyEstaEnJaque($simulado, $pieza->color());
    }

    private function clonarTablero(Tablero $original): Tablero
    {
        $copia = new Tablero();

        foreach (self::COLUMNAS as $col) {
            for ($fila = 1; $fila <= 8; $fila++) {
                $casilla = new Casilla($col, $fila);
                $pieza = $original->piezaEn($casilla);
                if ($pieza !== null) {
                    $copia->colocarPieza($casilla, new Pieza($pieza->color(), $pieza->nombre()));
                }
            }
        }

        return $copia;
    }

    private function buscarRey(Tablero $tablero, string $colorRey): ?Casilla
    {
        foreach (self::COLUMNAS as $col) {
            for ($fila = 1; $fila <= 8; $fila++) {
                $casilla = new Casilla($col, $fila);
                $pieza = $tablero->piezaEn($casilla);
                if ($pieza !== null && $pieza->nombre() === 'rey' && $pieza->color() === $colorRey) {
                    return $casilla;
                }
            }
        }

        return null;
    }

    private function indiceColumna(string $columna): int
    {
        $indice = array_search($columna, self::COLUMNAS, true);
        return $indice === false ? -1 : $indice;
    }
}