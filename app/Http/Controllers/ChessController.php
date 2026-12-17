<?php

declare(strict_types=1);

namespace App\Interface\Http;

use App\Hexagon\Application\UseCase\MovePiece;
use App\Hexagon\Application\UseCase\StartGame;
use App\Hexagon\Domain\Model\Casilla;
use App\Hexagon\Domain\Model\GameMode;
use App\Hexagon\Domain\Model\Partida;
use DomainException;
use InvalidArgumentException;

final class ChessController
{
    public function __construct(
        private readonly StartGame $startGame,
        private readonly MovePiece $movePiece
    ) {}

    /** @param array<string, mixed> $input */
    public function nuevaPartida(array $input = []): array
    {
        try {
            $opcion = isset($input['modo']) ? (string) $input['modo'] : 'local';
            $modo = new GameMode($opcion);
            $partida = $this->startGame->ejecutar($modo);

            return [
                'status' => 201,
                'data' => [
                    'ok' => true,
                    'partida' => $this->serializarPartida($partida),
                ],
            ];
        } catch (InvalidArgumentException | DomainException $e) {
            return [
                'status' => 422,
                'data' => [
                    'ok' => false,
                    'error' => $e->getMessage(),
                ],
            ];
        }
    }

    /** @param array<string, mixed> $input */
    public function mover(Partida $partida, array $input): array
    {
        try {
            $origen = Casilla::desdeTexto((string) ($input['origen'] ?? ''));
            $destino = Casilla::desdeTexto((string) ($input['destino'] ?? ''));
            $coronacion = !empty($input['coronacion']) ? (string) $input['coronacion'] : null;

            $this->movePiece->ejecutar($partida, $origen, $destino, $coronacion);

            return [
                'status' => 200,
                'data' => [
                    'ok' => true,
                    'partida' => $this->serializarPartida($partida),
                ],
            ];
        } catch (InvalidArgumentException | DomainException $e) {
            return [
                'status' => 422,
                'data' => [
                    'ok' => false,
                    'error' => $e->getMessage(),
                ],
            ];
        }
    }

    /** @return array<string, mixed> */
    private function serializarPartida(Partida $partida): array
    {
        $tablero = $partida->tablero();
        $casillas = [];

        foreach (['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'] as $col) {
            for ($fila = 1; $fila <= 8; $fila++) {
                $casilla = new Casilla($col, $fila);
                $pieza = $tablero->piezaEn($casilla);
                $casillas[$casilla->aTexto()] = $pieza === null
                    ? null
                    : [
                        'color' => $pieza->color(),
                        'nombre' => $pieza->nombre(),
                    ];
            }
        }

        return [
            'modo' => $partida->modo()->opcion(),
            'turno' => $partida->turnoActual(),
            'estado' => $partida->estado(),
            'casilla_al_paso' => $partida->casillaAlPaso()?->aTexto(),
            'historial' => $partida->historialMovimientos(),
            'tablero' => $casillas,
        ];
    }
}