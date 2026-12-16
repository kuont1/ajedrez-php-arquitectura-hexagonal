<?php

// Obliga a PHP a respetar los tipos exactos (por ejemplo, si pide int no acepta "2" como texto).
declare(strict_types=1);

// Ruta lógica dentro del núcleo hexagonal. Indica que esta clase pertenece al Dominio.
// No lleva ningún "use" de Laravel porque el dominio debe ser independiente del framework.
namespace App\Hexagon\Domain\Model;

// Importamos la excepción estándar de PHP para avisar cuando alguien pasa datos inválidos.
use InvalidArgumentException;

// "final" significa que ninguna otra clase debería heredar de esta.
// Representa un Objeto de Valor (Value Object): una casilla válida del tablero (ej. e2).
final class Casilla
{
    // El constructor se ejecuta automáticamente al hacer "new Casilla(...)".
    // "private readonly" crea las propiedades y evita que se cambien después de creadas (inmutabilidad).
    public function __construct(
        private readonly string $columna, // Letra de la columna: 'a' a 'h'
        private readonly int $fila        // Número de la fila: 1 a 8
    ) {
        // Definimos las únicas columnas válidas en un tablero estándar de ajedrez.
        $columnasValidas = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];

        // "in_array(..., true)" verifica que $columna esté en el arreglo con comparación estricta.
        // El signo "!" niega la condición: si NO está permitida, lanzamos un error.
        if (!in_array($columna, $columnasValidas, true)) {
            // Las llaves {} dentro de comillas dobles permiten insertar el valor de la variable.
            throw new InvalidArgumentException("Columna inválida: {$columna}. Debe ir de 'a' a 'h'.");
        }

        // Validamos que la fila esté dentro del rango 1..8.
        if ($fila < 1 || $fila > 8) {
            throw new InvalidArgumentException("Fila inválida: {$fila}. Debe ir de 1 a 8.");
        }
    }

    // "public static" permite llamar este método sin crear antes el objeto con "new":
    // Ejemplo: Casilla::desdeTexto('e2')
    public static function desdeTexto(string $coordenada): self
    {
        // "trim" quita espacios en blanco al inicio/final; "strtolower" pasa todo a minúsculas.
        $limpia = strtolower(trim($coordenada));

        // "strlen" mide la cantidad de caracteres. Una coordenada tipo "e2" debe tener exactamente 2.
        if (strlen($limpia) !== 2) {
            throw new InvalidArgumentException("Coordenada inválida: {$coordenada}. Usa formato como 'e2'.");
        }

        // $limpia[0] toma el primer carácter (la columna, ej. 'e').
        // (int) $limpia[1] convierte el segundo carácter a número entero (la fila, ej. 2).
        // "self" crea y devuelve una nueva instancia de esta misma clase Casilla.
        return new self($limpia[0], (int) $limpia[1]);
    }

    // Método lector (getter) para consultar la columna sin poder modificarla desde fuera.
    // ": string" indica que este método siempre devolverá un texto (string).
    public function columna(): string
    {
        return $this->columna;
    }

    // ": int" indica que este método siempre devolverá un número entero (integer).
    public function fila(): int
    {
        return $this->fila;
    }

    // Une la columna y la fila con el punto "." (operador de concatenación en PHP).
    // Ejemplo: 'e' . 2 => "e2".
    public function aTexto(): string
    {
        return $this->columna . $this->fila;
    }

    // Compara esta casilla con otra ($otra) para saber si representan la misma posición.
    // ": bool" indica que devuelve verdadero (true) o falso (false).
    public function esIgualA(self $otra): bool
    {
        return $this->columna === $otra->columna && $this->fila === $otra->fila;
    }
}