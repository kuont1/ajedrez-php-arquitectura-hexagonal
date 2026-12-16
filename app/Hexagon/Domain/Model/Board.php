<?php

declare(strict_types=1);

namespace App\Hexagon\Domain\Model;

final class Tablero
{
    /** @var array<string, Pieza> */
    private array $piezas = [];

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