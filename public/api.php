<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/app/Hexagon/Domain/Model/Square.php';
require_once dirname(__DIR__) . '/app/Hexagon/Domain/Model/Piece.php';
require_once dirname(__DIR__) . '/app/Hexagon/Domain/Model/Board.php';
require_once dirname(__DIR__) . '/app/Hexagon/Domain/Model/GameMode.php';
require_once dirname(__DIR__) . '/app/Hexagon/Domain/Model/Partida.php';
require_once dirname(__DIR__) . '/app/Hexagon/Domain/Service/ValidarMovimiento.php';
require_once dirname(__DIR__) . '/app/Hexagon/Domain/Service/EvaluarEstadoPartida.php';
require_once dirname(__DIR__) . '/app/Hexagon/Application/UseCase/StartGame.php';
require_once dirname(__DIR__) . '/app/Hexagon/Application/UseCase/MovePiece.php';
require_once dirname(__DIR__) . '/http/controllers/ChessdController.php';

use App\Hexagon\Application\UseCase\MovePiece;
use App\Hexagon\Application\UseCase\StartGame;
use App\Hexagon\Domain\Model\GameMode;
use App\Hexagon\Domain\Model\Partida;
use App\Hexagon\Domain\Service\EvaluarEstadoPartida;
use App\Hexagon\Domain\Service\ValidarMovimiento;
use App\Interface\Http\ChessController;

session_start();
header('Content-Type: application/json; charset=utf-8');

$rawBody = file_get_contents('php://input');
$jsonData = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : [];
$input = is_array($jsonData) && $jsonData !== [] ? $jsonData : $_POST;

$accion = (string) ($input['accion'] ?? $_GET['accion'] ?? '');

$validador = new ValidarMovimiento();
$evaluador = new EvaluarEstadoPartida($validador);
$controller = new ChessController(
    new StartGame(),
    new MovePiece($validador, $evaluador)
);

if ($accion === 'nueva') {
    $res = $controller->nuevaPartida($input);

    if ($res['status'] === 201) {
        $start = new StartGame();
        $_SESSION['partida'] = $start->ejecutar(
            new GameMode((string) ($input['modo'] ?? 'local'))
        );
    }

    http_response_code($res['status']);
    echo json_encode($res['data'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($accion === 'mover') {
    if (!isset($_SESSION['partida']) || !($_SESSION['partida'] instanceof Partida)) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'No hay una partida activa.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $partida = $_SESSION['partida'];
    $res = $controller->mover($partida, $input);

    http_response_code($res['status']);
    echo json_encode($res['data'], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'Acción no válida.'], JSON_UNESCAPED_UNICODE);