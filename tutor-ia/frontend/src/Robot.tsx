import { useId } from "react";
import simbolo from "./marca/cee-simbolo.png";

/**
 * Robot del tutor: busto blanco con visor oscuro y el isotipo del CEE en el pecho.
 * Pensado para ir sobre el círculo rojo del botón y de la cabecera.
 */
export default function Robot({ className }: { className?: string }) {
  const placa = `placa-${useId().replace(/:/g, "")}`;
  return (
    <svg className={className} viewBox="0 0 64 64" aria-hidden="true" focusable="false">
      <defs>
        <clipPath id={placa}>
          <rect x="22" y="39" width="20" height="20" rx="4" />
        </clipPath>
      </defs>

      {/* Antena */}
      <line x1="32" y1="7" x2="32" y2="13" stroke="#fff" strokeWidth="2" strokeLinecap="round" />
      <circle className="robot-antena" cx="32" cy="6" r="2.6" fill="#fff" />

      {/* Orejas */}
      <rect x="12.5" y="18" width="4" height="9" rx="2" fill="#d6d6d6" />
      <rect x="47.5" y="18" width="4" height="9" rx="2" fill="#d6d6d6" />

      {/* Cabeza y visor */}
      <rect x="15" y="12" width="34" height="21" rx="9" fill="#fff" />
      <rect x="19.5" y="16" width="25" height="13" rx="6.5" fill="#141414" />
      <g className="robot-ojos" fill="#fff">
        <ellipse cx="27" cy="21.5" rx="2.6" ry="2.8" />
        <ellipse cx="37" cy="21.5" rx="2.6" ry="2.8" />
      </g>
      <path d="M28.5 25.6 Q32 27.6 35.5 25.6" fill="none" stroke="#fff" strokeWidth="1.4" strokeLinecap="round" />

      {/* Cuello y cuerpo */}
      <rect x="27" y="32" width="10" height="4" fill="#d6d6d6" />
      <rect x="12" y="35" width="40" height="34" rx="11" fill="#fff" />

      {/* Placa con el isotipo del CEE */}
      <image href={simbolo} x="22" y="39" width="20" height="20" clipPath={`url(#${placa})`} preserveAspectRatio="xMidYMid slice" />
      <rect x="22" y="39" width="20" height="20" rx="4" fill="none" stroke="#d6d6d6" strokeWidth="1" />
    </svg>
  );
}
