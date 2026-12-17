<?php

declare(strict_types=1);

namespace App\Hexagon\Domain\Model;

final class Tablero
{
    /** @var array<string, Pieza> */
    private array $piezas = [];



    public static function inicial(): self
    {
        $tablero = new self();

        $columnas = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];
        $ordenPiezas = ['torre', 'caballo', 'alfil', 'dama', 'rey', 'alfil', 'caballo', 'torre'];

        foreach ($columnas as $indice => $columna) {
            $tipoPieza = $ordenPiezas[$indice];

            // Piezas mayores y menores en filas 1 y 8
            $tablero->colocarPieza(new Casilla($columna, 1), new Pieza('blanco', $tipoPieza));
            $tablero->colocarPieza(new Casilla($columna, 8), new Pieza('negro', $tipoPieza));

            // 8 peones blancos (fila 2) y 8 peones negros (fila 7)
            $tablero->colocarPieza(new Casilla($columna, 2), new Pieza('blanco', 'peon'));
            $tablero->colocarPieza(new Casilla($columna, 7), new Pieza('negro', 'peon'));
        }

        return $tablero;
    }

    public function colocarPieza(Casilla $casilla, Pieza $pieza): void
    {
        $this->piezas[$casilla->aTexto()] = $pieza;
    }

    public function piezaEn(Casilla $casilla): ?Pieza
    {
        return $this->piezas[$casilla->aTexto()] ?? null;
    }

    public function estaVacia(Casilla $casilla): bool
    {
        return $this->piezaEn($casilla) === null;
    }

    public function quitarPieza(Casilla $casilla): void
    {
        unset($this->piezas[$casilla->aTexto()]);
    }
}