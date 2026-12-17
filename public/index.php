<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Ajedrez Hexagonal</title>
  <style>
    :root {
      --casilla-clara: #f0d9b5;
      --casilla-oscura: #b58863;
      --seleccion: rgba(246, 246, 105, 0.75);
      --ultimo-mov: rgba(155, 199, 0, 0.45);
      --tamano-casilla: 68px;
    }

    body {
      margin: 0;
      font-family: system-ui, -apple-system, sans-serif;
      background: #181a1f;
      color: #f1f5f9;
      display: flex;
      min-height: 100vh;
      justify-content: center;
      align-items: center;
      padding: 20px;
    }

    .app {
      display: grid;
      grid-template-columns: auto 300px;
      gap: 24px;
      align-items: start;
    }

    #tablero {
      display: grid;
      grid-template-columns: repeat(8, var(--tamano-casilla));
      grid-template-rows: repeat(8, var(--tamano-casilla));
      border: 4px solid #334155;
      border-radius: 6px;
      overflow: hidden;
      user-select: none;
    }

    .casilla {
      width: var(--tamano-casilla);
      height: var(--tamano-casilla);
      display: flex;
      align-items: center;
      justify-content: center;
      position: relative;
      cursor: pointer;
      transition: filter 0.15s ease, background-color 0.2s ease;
    }

    .casilla.clara { background: var(--casilla-clara); color: #1e293b; }
    .casilla.oscura { background: var(--casilla-oscura); color: #f8fafc; }
    .casilla.seleccionada { outline: 3px solid #facc15; outline-offset: -3px; background-color: var(--seleccion); }
    .casilla.ultimo-mov { box-shadow: inset 0 0 0 999px var(--ultimo-mov); }

    .coord {
      position: absolute;
      top: 3px;
      left: 4px;
      font-size: 10px;
      opacity: 0.65;
      pointer-events: none;
    }

    /* Espacio listo para tus assets (PNG / SVG / WebP) */
    .pieza-img {
      width: 82%;
      height: 82%;
      object-fit: contain;
      pointer-events: none;
      animation: aparecerPieza 0.22s ease-out;
      transition: transform 0.18s ease;
    }

    .casilla:hover .pieza-img {
      transform: scale(1.06);
    }

    /* Respaldo visual si aún no pusiste la imagen en public/assets/ */
    .pieza-fallback {
      font-size: 13px;
      font-weight: 700;
      text-align: center;
      line-height: 1.1;
      pointer-events: none;
      animation: aparecerPieza 0.22s ease-out;
    }

    @keyframes aparecerPieza {
      from { opacity: 0; transform: scale(0.82); }
      to   { opacity: 1; transform: scale(1); }
    }

    .panel {
      background: #22262f;
      border: 1px solid #334155;
      border-radius: 8px;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .relojes {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px;
    }

    .reloj {
      background: #181a1f;
      border: 1px solid #334155;
      border-radius: 6px;
      padding: 8px;
      text-align: center;
    }

    .reloj.activo {
      border-color: #38bdf8;
      box-shadow: 0 0 0 1px #38bdf8;
    }

    .reloj .tiempo {
      font-size: 20px;
      font-weight: 700;
      font-variant-numeric: tabular-nums;
      margin-top: 4px;
    }

    button, select {
      padding: 8px 10px;
      border-radius: 6px;
      border: 1px solid #475569;
      background: #0f172a;
      color: #f8fafc;
      font-size: 14px;
    }

    button {
      background: #2563eb;
      border-color: #3b82f6;
      cursor: pointer;
      font-weight: 600;
    }

    button:hover { background: #1d4ed8; }

    .mensaje {
      min-height: 20px;
      font-size: 13px;
      color: #fca5a5;
    }

    .historial {
      max-height: 180px;
      overflow-y: auto;
      background: #181a1f;
      border-radius: 6px;
      padding: 8px;
      font-size: 12px;
      font-family: monospace;
    }

    @media (max-width: 820px) {
      .app { grid-template-columns: 1fr; justify-items: center; }
    }
  </style>
</head>
<body>
  <div class="app">
    <div id="tablero" aria-label="Tablero de ajedrez"></div>

    <aside class="panel">
      <div style="display:flex; gap:8px;">
        <select id="modo">
          <option value="local">Local</option>
        </select>
        <button id="btn-nueva" type="button">Nueva partida</button>
      </div>

      <div class="relojes">
        <div id="reloj-blanco" class="reloj">
          <div>Blancas</div>
          <div id="tiempo-blanco" class="tiempo">05:00</div>
        </div>
        <div id="reloj-negro" class="reloj">
          <div>Negras</div>
          <div id="tiempo-negro" class="tiempo">05:00</div>
        </div>
      </div>

      <div>
        <div><strong>Turno:</strong> <span id="turno">-</span></div>
        <div><strong>Estado:</strong> <span id="estado">-</span></div>
      </div>

      <div>
        <label for="coronacion">Coronación (si aplica): </label>
        <select id="coronacion">
          <option value="dama">Dama</option>
          <option value="torre">Torre</option>
          <option value="alfil">Alfil</option>
          <option value="caballo">Caballo</option>
        </select>
      </div>

      <div id="mensaje" class="mensaje"></div>

      <div>
        <strong>Historial</strong>
        <div id="historial" class="historial"></div>
      </div>
    </aside>
  </div>

  <script>
    const COLUMNAS = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];
    const TIEMPO_INICIAL_SEG = 300; // 5 minutos por turno (puedes cambiarlo)

    let estadoPartida = null;
    let casillaSeleccionada = null;
    let ultimoMovimiento = null; // { origen, destino }
    let tiempos = { blanco: TIEMPO_INICIAL_SEG, negro: TIEMPO_INICIAL_SEG };
    let intervaloReloj = null;

    const elTablero = document.getElementById('tablero');
    const elTurno = document.getElementById('turno');
    const elEstado = document.getElementById('estado');
    const elMensaje = document.getElementById('mensaje');
    const elHistorial = document.getElementById('historial');
    const elCoronacion = document.getElementById('coronacion');

    function formatearTiempo(seg) {
      const s = Math.max(0, seg);
      const min = String(Math.floor(s / 60)).padStart(2, '0');
      const rest = String(s % 60).padStart(2, '0');
      return `${min}:${rest}`;
    }

    function actualizarRelojesUI() {
      document.getElementById('tiempo-blanco').textContent = formatearTiempo(tiempos.blanco);
      document.getElementById('tiempo-negro').textContent = formatearTiempo(tiempos.negro);
      const turno = estadoPartida?.turno;
      document.getElementById('reloj-blanco').classList.toggle('activo', turno === 'blanco' && estadoPartida?.estado === 'en_curso');
      document.getElementById('reloj-negro').classList.toggle('activo', turno === 'negro' && estadoPartida?.estado === 'en_curso');
    }

    function iniciarCronometroTurno() {
      clearInterval(intervaloReloj);
      actualizarRelojesUI();

      if (!estadoPartida || estadoPartida.estado !== 'en_curso') {
        return;
      }

      intervaloReloj = setInterval(() => {
        const turno = estadoPartida.turno;
        if (tiempos[turno] > 0) {
          tiempos[turno] -= 1;
          actualizarRelojesUI();
        }
        if (tiempos[turno] <= 0) {
          clearInterval(intervaloReloj);
          elMensaje.textContent = `Se agotó el tiempo de ${turno}.`;
        }
      }, 1000);
    }

    // Ruta esperada para tus assets: public/assets/piezas/<color>_<nombre>.png
    function rutaAssetPieza(pieza) {
      return `./assets/piezas/${pieza.color}_${pieza.nombre}.png`;
    }

    function renderizarTablero() {
      elTablero.innerHTML = '';
      const casillas = estadoPartida?.tablero || {};

      // Fila 8 arriba hasta fila 1 abajo
      for (let fila = 8; fila >= 1; fila--) {
        for (let cIdx = 0; cIdx < COLUMNAS.length; cIdx++) {
          const col = COLUMNAS[cIdx];
          const coord = `${col}${fila}`;
          const esClara = (fila + cIdx) % 2 !== 0;

          const div = document.createElement('div');
          div.className = `casilla ${esClara ? 'clara' : 'oscura'}`;
          div.dataset.coord = coord;

          if (casillaSeleccionada === coord) {
            div.classList.add('seleccionada');
          }
          if (ultimoMovimiento && (ultimoMovimiento.origen === coord || ultimoMovimiento.destino === coord)) {
            div.classList.add('ultimo-mov');
          }

          const spanCoord = document.createElement('span');
          spanCoord.className = 'coord';
          spanCoord.textContent = coord;
          div.appendChild(spanCoord);

          const pieza = casillas[coord];
          if (pieza) {
            const img = document.createElement('img');
            img.className = 'pieza-img';
            img.src = rutaAssetPieza(pieza);
            img.alt = `${pieza.nombre} ${pieza.color}`;

            // Si aún no colocas la imagen en public/assets/piezas/, muestra texto legible sin romper el tablero
            img.onerror = () => {
              img.remove();
              const fb = document.createElement('div');
              fb.className = 'pieza-fallback';
              fb.textContent = `${pieza.nombre.slice(0, 3).toUpperCase()}\n(${pieza.color[0].toUpperCase()})`;
              div.appendChild(fb);
            };

            div.appendChild(img);
          }

          div.addEventListener('click', () => onClicCasilla(coord));
          elTablero.appendChild(div);
        }
      }
    }

    function renderizarInfo() {
      if (!estadoPartida) return;
      elTurno.textContent = estadoPartida.turno;
      elEstado.textContent = estadoPartida.estado;
      elHistorial.innerHTML = (estadoPartida.historial || [])
        .map((mov, i) => `<div>${i + 1}. ${mov}</div>`)
        .join('');
      iniciarCronometroTurno();
    }

    async function nuevaPartida() {
      elMensaje.textContent = '';
      casillaSeleccionada = null;
      ultimoMovimiento = null;
      tiempos = { blanco: TIEMPO_INICIAL_SEG, negro: TIEMPO_INICIAL_SEG };

      const modo = document.getElementById('modo').value;
      const resp = await fetch('./api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'nueva', modo })
      });
      const data = await resp.json();

      if (!data.ok) {
        elMensaje.textContent = data.error || 'No se pudo iniciar la partida.';
        return;
      }

      estadoPartida = data.partida;
      renderizarTablero();
      renderizarInfo();
    }

    async function enviarMovimiento(origen, destino) {
      elMensaje.textContent = '';
      const coronacion = elCoronacion.value;

      const resp = await fetch('./api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ accion: 'mover', origen, destino, coronacion })
      });
      const data = await resp.json();

      if (!data.ok) {
        elMensaje.textContent = data.error || 'Movimiento inválido.';
        return;
      }

      ultimoMovimiento = { origen, destino };
      estadoPartida = data.partida;
      renderizarTablero();
      renderizarInfo();
    }

    function onClicCasilla(coord) {
      if (!estadoPartida || estadoPartida.estado !== 'en_curso') return;

      if (!casillaSeleccionada) {
        const pieza = estadoPartida.tablero?.[coord];
        if (!pieza) {
          elMensaje.textContent = `No hay pieza en ${coord}.`;
          return;
        }
        if (pieza.color !== estadoPartida.turno) {
          elMensaje.textContent = `Es turno de ${estadoPartida.turno}.`;
          return;
        }
        elMensaje.textContent = '';
        casillaSeleccionada = coord;
        renderizarTablero();
        return;
      }

      if (casillaSeleccionada === coord) {
        casillaSeleccionada = null;
        renderizarTablero();
        return;
      }

      const origen = casillaSeleccionada;
      casillaSeleccionada = null;
      enviarMovimiento(origen, coord);
    }

    document.getElementById('btn-nueva').addEventListener('click', nuevaPartida);
    nuevaPartida();
  </script>
</body>
</html>