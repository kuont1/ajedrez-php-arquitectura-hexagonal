# Bitácora de Desarrollo - Ajedrez en PHP

## 2026-12-16 - Definición de clases iniciales del dominio
- **Objetivo:** Modelar los conceptos fundamentales del ajedrez en PHP puro sin dependencias de frameworks.
- **¿Qué se construyó?**
  - `Casilla`: Valida coordenadas válidas del tablero (`a1` hasta `h8`).
  - `Pieza`: Valida color (`blanco` / `negro`) y tipo de pieza, y expone consultas básicas.
  - `GameMode`: Define y valida las opciones del menú inicial (`solo`, `local`, `multijugador`, `aprendizaje`, `opciones`).
  - `Tablero`: Gestiona las casillas ocupadas mediante un arreglo asociativo (`casilla => Pieza`) para colocar, consultar y quitar piezas.
- **Decisiones y aprendizajes:**
  - Se decidió que el estado de ocupación viva en `Tablero` y no en `Casilla` para facilitar el movimiento y captura de piezas.
  - Las reglas de movimiento van en servicios dedicados para mantener limpia la clase `Pieza`.

## 2026-12-16 - Adaptador HTTP, endpoint JSON e interfaz inicial
- **Enfoque:** Transición de pruebas en consola hacia interfaz web manteniendo arquitectura hexagonal.
- **Avances realizados:**
  - Revisión y ajuste de `ChessController` (`http/controllers/ChessdController.php`) como adaptador de entrada/salida (`nuevaPartida` y `mover`).
  - Creación de `public/` y `public/assets/` para recursos gráficos.
  - Implementación del endpoint JSON inicial en `public/api.php` con `session_start()` para persistir la partida en `$_SESSION`.
  - Creación de la interfaz base en `public/index.php` con tablero, panel lateral, selector de coronación, historial y cronómetro por turno.
- **Pendientes para la siguiente sesión:**
  - Revisar en consola/red la respuesta de `./api.php` al iniciar partida para que las piezas se rendericen en el tablero.
  - Incorporar assets visuales propios en `public/assets/`, animaciones y ajustes del cronómetro.