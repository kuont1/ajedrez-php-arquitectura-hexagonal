# Bitácora de Desarrollo - Ajedrez en PHP

## 2026-12-16 - Definición de clases iniciales del dominio
**Objetivo:** Modelar los conceptos fundamentales del ajedrez en PHP puro sin dependencias de frameworks.

### ¿Qué se construyó?
* Casilla: Valida coordenadas válidas del tablero (1 hasta h8).
* Pieza: Valida color (lanco/
egro) y tipo de pieza, y expone consultas básicas.
* GameMode: Define y valida las opciones del menú inicial (Solo, local, multijugador, prendizaje, opciones).
* Tablero: Gestiona las casillas ocupadas mediante un arreglo asociativo (casilla => Pieza) para colocar, consultar y quitar piezas.

### Decisiones y aprendizajes
* Se decidió que el estado de ocupación viva en Tablero y no en Casilla para facilitar el movimiento y captura de piezas.
* Las reglas de movimiento irán en un servicio aparte para mantener limpia la clase Pieza.
