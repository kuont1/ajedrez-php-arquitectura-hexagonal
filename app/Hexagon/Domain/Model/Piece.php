<?php

declare(strict_types=1);

namespace App\Hexagon\Domain\Model;

use InvalidArgumentException;

final class Pieza
{
    public function __construct(
        private readonly string $color,
        private readonly string $nombre
        ) 
    {
        $nombres_validos = ['peon', 'torre', 'caballo', 'alfil', 'dama', 'rey'];
        $colores_validos = ['blanco', 'negro'];

        if (!in_array($nombre, $nombres_validos, true)) {
            throw new InvalidArgumentException('Nombre de pieza invalido');
        }

        if (!in_array($color, $colores_validos, true)) {
            throw new InvalidArgumentException('Color invalido');
        }
    } 


    public function color(): string
    {
        return $this->color;
    }

    public function nombre(): string
    {
        return $this->nombre;
    }

    public function esBlanca(): bool
    {
        return $this->color === 'blanco';
    }

    public function esNegra(): bool
    {
        return $this->color === 'negro';
    }

    public function esDelMismoColor(self $otra): bool
    {
        return $this->color === $otra->color;
    }

} 