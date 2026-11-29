/**
 * Entrada de `tutor-cee.js`: el chat en un solo archivo para pegar en el Campus (Moodle → "HTML adicional"):
 *
 *   <script src="https://servidor-del-tutor/tutor-cee.js" data-api="https://servidor-del-tutor/api" defer></script>
 *
 * En el campus del CEE va con `data-token="/local/cee/tutor/token.php"`: el widget pide ahí (con la sesión de Moodle)
 * el token firmado con los cursos del alumno y el tutor responde solo con el material de esos cursos.
 *
 * Crea su propio contenedor al final de la página y monta el chat dentro de un Shadow DOM, para que los estilos de
 * Moodle no cambien los del chat ni al revés. Si la API está caída, la página del Campus sigue funcionando.
 */
import { StrictMode } from "react";
import { createRoot } from "react-dom/client";
import { usarApi, usarToken } from "./api";
import estilos from "./estilos.css?inline";
import { usarSesion, Widget } from "./Widget";

// Hay que leerlo ahora: document.currentScript solo existe mientras el script se está ejecutando.
const script = document.currentScript as HTMLScriptElement | null;
const api = script?.dataset.api;
if (api) usarApi(api);
const tokenUrl = script?.dataset.token;
if (tokenUrl) usarToken(tokenUrl);
// Sesión del campus: la conversación sigue al cambiar de página y se descarta si cambia la persona.
usarSesion(script?.dataset.sesion ?? "");

/** Barras fijas arriba de la página (la de Moodle es `nav.navbar.fixed-top`): el chat no debe quedar debajo. */
const BARRAS_FIJAS = "nav.fixed-top, .navbar.fixed-top, header.fixed-top";

/** Pone en `--tutor-arriba` cuánto ocupa la barra fija de la página, y lo actualiza si cambia de alto. */
function reservarBarraSuperior(anfitrion: HTMLElement): void {
  const medir = () => {
    let abajo = 0;
    document.querySelectorAll<HTMLElement>(BARRAS_FIJAS).forEach((barra) => {
      const r = barra.getBoundingClientRect();
      if (r.height > 0 && r.top <= 1) abajo = Math.max(abajo, r.bottom);
    });
    anfitrion.style.setProperty("--tutor-arriba", `${Math.round(abajo)}px`);
  };
  medir();
  window.addEventListener("resize", medir);
  if ("ResizeObserver" in window) {
    const observador = new ResizeObserver(medir);
    document.querySelectorAll(BARRAS_FIJAS).forEach((barra) => observador.observe(barra));
  }
}

function montar(): void {
  if (document.getElementById("tutor-cee")) return; // pegado dos veces: un solo chat
  const anfitrion = document.createElement("div");
  anfitrion.id = "tutor-cee";
  document.body.appendChild(anfitrion);
  const sombra = anfitrion.attachShadow({ mode: "open" });
  const estilo = document.createElement("style");
  estilo.textContent = estilos;
  const raiz = document.createElement("div");
  sombra.append(estilo, raiz);
  reservarBarraSuperior(anfitrion);
  createRoot(raiz).render(
    <StrictMode>
      <Widget />
    </StrictMode>,
  );
}

if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", montar);
else montar();
