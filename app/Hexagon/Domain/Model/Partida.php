<?php

declare(strict_types=1);

namespace App\Hexagon\Domain\Model;

use DomainException;

final class Partida
{
    private string $turnoActual = 'blanco';
    private ?Casilla $casillaAlPaso = null;
    private string $estado = 'en_curso'; // 'en_curso', 'jaque_mate', 'tablas'

    /** @var array<string, bool> */
    private array $piezasMovidas = [
        'rey_blanco'         => false,
        'torre_blanca_a1'    => false,
        'torre_blanca_h1'    => false,
        'rey_negro'          => false,
        'torre_negra_a8'     => false,
        'torre_negra_h8'     => false,
    ];

    /** @var array<int, string> */
    private array $historialMovimientos = [];

    private function __construct(
        private readonly Tablero $tablero,
        private readonly GameMode $modo
    ) {}

    public static function nueva(GameMode $modo): self
    {
        return new self(Tablero::inicial(), $modo);
    }

    public function tablero(): Tablero
    {
        return $this->tablero;
    }

    public function modo(): GameMode
    {
        return $this->modo;
    }

    public function turnoActual(): string
    {
        return $this->turnoActual;
    }

    public function casillaAlPaso(): ?Casilla
    {
        return $this->casillaAlPaso;
    }

    public function estado(): string
    {
        return $this->estado;
    }

    /** @return array<int, string> */
    public function historialMovimientos(): array
    {
        return $this->historialMovimientos;
    }

    public function esTurnoDe(Pieza $pieza): bool
    {
        return $pieza->color() === $this->turnoActual;
    }

    public function puedeEnrocarCorto(string $color): bool
    {
        return $color === 'blanco'
            ? !$this->piezasMovidas['rey_blanco'] && !$this->piezasMovidas['torre_blanca_h1']
            : !$this->piezasMovidas['rey_negro'] && !$this->piezasMovidas['torre_negra_h8'];
    }

    public function puedeEnrocarLargo(string $color): bool
    {
        return $color === 'blanco'
            ? !$this->piezasMovidas['rey_blanco'] && !$this->piezasMovidas['torre_blanca_a1']
            : !$this->piezasMovidas['rey_negro'] && !$this->piezasMovidas['torre_negra_a8'];
    }

    public function registrarMovimiento(
        Pieza $piezaMovida,
        Casilla $origen,
        Casilla $destino,
        ?Casilla $nuevaCasillaAlPaso = null
    ): void {
        if ($this->estado !== 'en_curso') {
            throw new DomainException('La partida ya ha finalizado.');
        }

        if (!$this->esTurnoDe($piezaMovida)) {
            throw new DomainException("No es el turno de las piezas {$piezaMovida->color()}s.");
        }

        $this->actualizarBanderasEnroque($piezaMovida, $origen);
        $this->casillaAlPaso = $nuevaCasillaAlPaso;
        $this->historialMovimientos[] = "{$piezaMovida->color()}:{$piezaMovida->nombre()}:{$origen->aTexto()}->{$destino->aTexto()}";
        $this->turnoActual = $this->turnoActual === 'blanco' ? 'negro' : 'blanco';
    }

    public function finalizar(string $nuevoEstado): void
    {
        $this->estado = $nuevoEstado;
    }

    private function actualizarBanderasEnroque(Pieza $pieza, Casilla $origen): void
    {
        if ($pieza->nombre() === 'rey') {
            if ($pieza->esBlanca()) {
                $this->piezasMovidas['rey_blanco'] = true;
            } else {
                $this->piezasMovidas['rey_negro'] = true;
            }
        }

        if ($pieza->nombre() === 'torre') {
            match ($origen->aTexto()) {
                'a1' => $this->piezasMovidas['torre_blanca_a1'] = true,
                'h1' => $this->piezasMovidas['torre_blanca_h1'] = true,
                'a8' => $this->piezasMovidas['torre_negra_a8'] = true,
                'h8' => $this->piezasMovidas['torre_negra_h8'] = true,
                default => null,
            };
        }
    }
}