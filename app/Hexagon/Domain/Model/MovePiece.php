<?php

declare(strict_types=1);

namespace App\Hexagon\Application\UseCase;

use App\Hexagon\Domain\Model\Casilla;
use App\Hexagon\Domain\Model\Partida;
use App\Hexagon\Domain\Model\Pieza;
use App\Hexagon\Domain\Service\ValidarMovimiento;
use App\Hexagon\Domain\Service\EvaluarEstadoPartida;
use DomainException;

final class MovePiece
{
    public function __construct(
        private readonly ValidarMovimiento $validador,
        private readonly EvaluarEstadoPartida $evaluadorEstado
    ) {}

    public function ejecutar(
        Partida $partida,
        Casilla $origen,
        Casilla $destino,
        ?string $piezaCoronacion = null
    ): void {
        if ($partida->estado() !== 'en_curso') {
            throw new DomainException('La partida ya ha terminado.');
        }

        $tablero = $partida->tablero();
        $pieza = $tablero->piezaEn($origen);

        if ($pieza === null) {
            throw new DomainException("No hay ninguna pieza en {$origen->aTexto()}.");
        }

        if (!$partida->esTurnoDe($pieza)) {
            throw new DomainException("Es el turno de {$partida->turnoActual()}, no de {$pieza->color()}.");
        }

        $casillaAlPasoActual = $partida->casillaAlPaso();

        if (!$this->validador->esValido($tablero, $origen, $destino, $casillaAlPasoActual, $partida)) {
            throw new DomainException("Movimiento inválido de {$origen->aTexto()} a {$destino->aTexto()}.");
        }

        // 1. Captura al paso: eliminar el peón rival situado detrás de la casilla destino
        $esCapturaAlPaso = $casillaAlPasoActual !== null
            && $destino->esIgualA($casillaAlPasoActual)
            && $pieza->nombre() === 'peon'
            && $tablero->estaVacia($destino);

        if ($esCapturaAlPaso) {
            $tablero->quitarPieza(new Casilla($destino->columna(), $origen->fila()));
        }

        // 2. Enroque: si el rey mueve 2 columnas, mover también la torre correspondiente
        if ($pieza->nombre() === 'rey' && $origen->columna() === 'e') {
            $fila = $origen->fila();
            if ($destino->columna() === 'g') {
                // Enroque corto: torre h -> f
                $torre = $tablero->piezaEn(new Casilla('h', $fila));
                if ($torre !== null) {
                    $tablero->quitarPieza(new Casilla('h', $fila));
                    $tablero->colocarPieza(new Casilla('f', $fila), $torre);
                }
            } elseif ($destino->columna() === 'c') {
                // Enroque largo: torre a -> d
                $torre = $tablero->piezaEn(new Casilla('a', $fila));
                if ($torre !== null) {
                    $tablero->quitarPieza(new Casilla('a', $fila));
                    $tablero->colocarPieza(new Casilla('d', $fila), $torre);
                }
            }
        }

        // 3. Mover la pieza principal (si había pieza rival en $destino, queda capturada)
        $tablero->quitarPieza($origen);

        // 4. Coronación si un peón llega a la fila 8 (blanco) o fila 1 (negro)
        $llegoAlFinal = ($pieza->esBlanca() && $destino->fila() === 8)
            || ($pieza->esNegra() && $destino->fila() === 1);

        if ($pieza->nombre() === 'peon' && $llegoAlFinal) {
            $nuevaPieza = new Pieza($pieza->color(), $piezaCoronacion ?? 'dama');
            $tablero->colocarPieza($destino, $nuevaPieza);
        } else {
            $tablero->colocarPieza($destino, $pieza);
        }

        // 5. Calcular si se habilita captura al paso para el siguiente turno
        $nuevaCasillaAlPaso = null;
        $deltaFila = $destino->fila() - $origen->fila();
        if ($pieza->nombre() === 'peon' && abs($deltaFila) === 2) {
            $filaIntermedia = $origen->fila() + ($deltaFila > 0 ? 1 : -1);
            $nuevaCasillaAlPaso = new Casilla($origen->columna(), $filaIntermedia);
        }

        // 6. Registrar movimiento, actualizar derechos de enroque y cambiar el turno
        $partida->registrarMovimiento($pieza, $origen, $destino, $nuevaCasillaAlPaso);
        $nuevoEstado = $this->evaluadorEstado->evaluar($partida);
        if ($nuevoEstado !== 'en_curso') {
            $partida->finalizar($nuevoEstado);
        }
    }
}