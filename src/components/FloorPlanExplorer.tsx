import { useEffect, useState } from 'react';
import { Download, Maximize2, X } from 'lucide-react';
import { BURGOS_80_DATA, type FloorZone } from '../data/burgos80';

export function FloorPlanExplorer() {
  const [selectedZone, setSelectedZone] = useState<FloorZone>(
    BURGOS_80_DATA.floorPlanZones[0]
  );
  const [hoveredId, setHoveredId] = useState<string | null>(null);
  const [zoomOpen, setZoomOpen] = useState(false);

  useEffect(() => {
    if (!zoomOpen) return;
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setZoomOpen(false);
    };
    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [zoomOpen]);

  const handleDownloadBlueprint = () => {
    const link = document.createElement('a');
    link.href = BURGOS_80_DATA.blueprintImage;
    link.download = 'Plano_Original_Burgos80_Oficina1101.png';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
  };

  const handleDownloadTechnicalSheet = () => {
    const htmlContent = `<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <title>Ficha Técnica — Burgos 80, Oficina 1101 | AD Capital</title>
  <style>
    body { font-family: system-ui, -apple-system, sans-serif; color: #111210; max-width: 820px; margin: 48px auto; padding: 0 24px; line-height: 1.5; }
    header { border-bottom: 2px solid #111210; padding-bottom: 16px; margin-bottom: 32px; display: flex; justify-content: space-between; align-items: baseline; }
    h1 { font-size: 28px; margin: 0; }
    .meta { font-size: 13px; color: #565651; }
    table { width: 100%; border-collapse: collapse; margin: 24px 0; }
    th, td { text-align: left; padding: 10px 0; border-bottom: 1px solid #d9d7d0; font-size: 14px; }
    th { width: 42%; color: #565651; font-weight: 500; }
    ul { padding-left: 18px; font-size: 14px; }
    .note { margin-top: 32px; padding: 16px; background: #f5f4f0; font-size: 12px; color: #565651; }
  </style>
</head>
<body>
  <header>
    <div>
      <div class="meta">AD CAPITAL · FICHA TÉCNICA COMERCIAL</div>
      <h1>Burgos 80 — Piso 11, Oficina 1101</h1>
    </div>
    <div class="meta">228 m²</div>
  </header>
  <table>
    <tr><th>Dirección</th><td>Calle Burgos 80, Las Condes, Santiago</td></tr>
    <tr><th>Ubicación</th><td>Piso 11 · Oficina 1101</td></tr>
    <tr><th>Superficie útil</th><td>228 m²</td></tr>
    <tr><th>Estacionamientos</th><td>6 unidades</td></tr>
    <tr><th>Bodega</th><td>1 unidad</td></tr>
    <tr><th>Estado</th><td>Oficina habilitada con terminaciones de primer nivel</td></tr>
    <tr><th>Conectividad</th><td>Cercanía a Avenida Apoquindo, Metro Alcántara y Metro Escuela Militar</td></tr>
  </table>
  <h2>Programa interior confirmado</h2>
  <ul>
    ${BURGOS_80_DATA.programItems.map((item) => `<li>${item}</li>`).join('')}
  </ul>
  <div class="note">
    Documento de antecedentes preliminares. Condiciones comerciales, canon de arriendo, gastos comunes y disponibilidad vigente se confirman directamente con AD Capital.
  </div>
</body>
</html>`;

    const blob = new Blob([htmlContent], { type: 'text/html;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = 'Ficha_Tecnica_Burgos80_Oficina1101.html';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
    URL.revokeObjectURL(url);
  };

  const renderInteractiveBlueprint = (isModal = false) => (
    <div
      className={`relative w-full overflow-hidden bg-[#FFFFFF] ${
        isModal ? 'max-w-[1320px]' : ''
      }`}
    >
      <div className="relative aspect-[4096/1384] w-full">
        <img
          src={BURGOS_80_DATA.blueprintImage}
          alt="Plano arquitectónico original de Burgos 80 — Piso 11, Oficina 1101"
          referrerPolicy="no-referrer"
          className="h-full w-full object-contain select-none"
        />

        {/* Precision Interactive Hotspot Overlay synchronized to 4096x1384 */}
        <svg
          viewBox="0 0 1000 338"
          className="absolute inset-0 h-full w-full select-none"
          role="group"
          aria-label="Zonas interactivas sobre el plano original de Oficina 1101"
        >
          {BURGOS_80_DATA.floorPlanZones.map((zone) => {
            const isSelected = selectedZone.id === zone.id;
            const isHovered = hoveredId === zone.id;
            const fillColor = isSelected
              ? 'rgba(30, 58, 47, 0.24)'
              : isHovered
                ? 'rgba(138, 109, 70, 0.16)'
                : 'rgba(255, 255, 255, 0.01)';
            const strokeColor = isSelected
              ? '#1E3A2F'
              : isHovered
                ? '#8A6D46'
                : 'transparent';

            return (
              <g
                key={zone.id}
                onClick={() => setSelectedZone(zone)}
                onMouseEnter={() => setHoveredId(zone.id)}
                onMouseLeave={() => setHoveredId(null)}
                className="cursor-pointer"
                role="button"
                tabIndex={0}
                aria-label={`Seleccionar recinto ${zone.name}`}
                onKeyDown={(e) => {
                  if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    setSelectedZone(zone);
                  }
                }}
              >
                {zone.shapes.map((shape, idx) =>
                  shape.kind === 'rect' ? (
                    <rect
                      key={idx}
                      x={shape.x}
                      y={shape.y}
                      width={shape.width}
                      height={shape.height}
                      fill={fillColor}
                      stroke={strokeColor}
                      strokeWidth={isSelected ? 2.5 : 1.5}
                      className="transition-all duration-150"
                    />
                  ) : (
                    <polygon
                      key={idx}
                      points={shape.points}
                      fill={fillColor}
                      stroke={strokeColor}
                      strokeWidth={isSelected ? 2.5 : 1.5}
                      className="transition-all duration-150"
                    />
                  )
                )}

                {/* Discrete Architectural Zone Tag */}
                <g transform={`translate(${zone.labelPoint.x}, ${zone.labelPoint.y})`}>
                  <rect
                    x="-17"
                    y="-10"
                    width="34"
                    height="18"
                    fill={isSelected ? '#1E3A2F' : '#111210'}
                    fillOpacity={isSelected || isHovered ? 0.94 : 0.72}
                  />
                  <text
                    x="0"
                    y="2.5"
                    textAnchor="middle"
                    fill="#F5F4F0"
                    fontSize="8.5"
                    fontWeight="500"
                    fontFamily="IBM Plex Mono, monospace"
                  >
                    {zone.code}
                  </text>
                </g>
              </g>
            );
          })}
        </svg>
      </div>
    </div>
  );

  return (
    <section
      id="planos"
      className="border-b border-[#111210]/12 bg-[#FFFFFF] py-12 lg:py-16"
    >
      <div className="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div className="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span className="font-mono text-xs text-[#565651]">
            04. Planos y Distribución
          </span>
          <span className="text-xs text-[#565651]">
            Plano original · Piso 11 · Oficina 1101 · 228 m²
          </span>
        </div>

        <div className="mb-8 flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
          <div>
            <h2 className="font-display text-3xl font-medium tracking-tight text-[#111210] sm:text-4xl [text-wrap:balance]">
              Planta arquitectónica original — Oficina 1101
            </h2>
            <p className="mt-3 max-w-2xl text-[15px] leading-relaxed text-[#565651] sm:text-base">
              Explore cada recinto directamente sobre el plano original de Burgos 80. Haga clic sobre cualquier área o código del listado para inspeccionar su programa.
            </p>
          </div>

          <div className="flex flex-wrap items-center gap-3">
            <button
              type="button"
              onClick={() => setZoomOpen(true)}
              className="inline-flex min-h-[44px] items-center gap-2 border border-[#111210]/25 bg-[#FFFFFF] px-4 py-2 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210] whitespace-nowrap shrink-0"
            >
              <Maximize2 className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Ampliar plano</span>
            </button>
            <button
              type="button"
              onClick={handleDownloadBlueprint}
              className="inline-flex min-h-[44px] items-center gap-2 border border-[#111210]/25 bg-[#F5F4F0] px-4 py-2 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210] whitespace-nowrap shrink-0"
            >
              <Download className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Descargar plano PNG</span>
            </button>
            <button
              type="button"
              onClick={handleDownloadTechnicalSheet}
              className="inline-flex min-h-[44px] items-center gap-2 bg-[#111210] px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors hover:bg-[#1E3A2F] whitespace-nowrap shrink-0"
            >
              <Download className="h-3.5 w-3.5" aria-hidden="true" />
              <span>Descargar ficha técnica</span>
            </button>
          </div>
        </div>

        {/* Full-Width Interactive Original Blueprint */}
        <div className="border border-[#111210]/15 bg-[#FFFFFF] p-4 sm:p-8">
          {renderInteractiveBlueprint(false)}
          <div className="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-[#111210]/10 pt-3 text-xs text-[#565651]">
            <span>
              Plano original Oficina 1101 · Haga clic en cualquier recinto o código (Z-01 a Z-09)
            </span>
            <span className="font-mono tabular-nums">
              Superficie útil total: 228 m²
            </span>
          </div>
        </div>

        {/* Selected Zone Detail + Clean Program Selector Strip */}
        <div className="mt-8 grid grid-cols-1 gap-8 lg:grid-cols-12">
          <div className="bg-[#F5F4F0] p-6 sm:p-7 lg:col-span-5">
            <span className="font-mono text-xs text-[#8A6D46]">
              {selectedZone.code} · {selectedZone.category}
            </span>
            <h3 className="mt-2 font-display text-2xl font-medium text-[#111210]">
              {selectedZone.name}
            </h3>
            <p className="mt-3 text-[15px] leading-relaxed text-[#565651]">
              {selectedZone.description}
            </p>
          </div>

          <div className="lg:col-span-7">
            <p className="mb-3 text-sm font-medium text-[#565651]">
              Distribución de recintos en planta (Oficina 1101)
            </p>
            <div className="grid grid-cols-1 gap-2 sm:grid-cols-3">
              {BURGOS_80_DATA.floorPlanZones.map((zone) => {
                const active = selectedZone.id === zone.id;
                return (
                  <button
                    key={zone.id}
                    type="button"
                    onClick={() => setSelectedZone(zone)}
                    className={`flex min-h-[48px] items-center justify-between border px-3.5 py-2.5 text-left text-sm font-medium transition-colors ${
                      active
                        ? 'border-[#1E3A2F] bg-[#1E3A2F] text-[#F5F4F0]'
                        : 'border-[#111210]/15 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50'
                    }`}
                  >
                    <span className="truncate pr-2">{zone.name}</span>
                    <span
                      className={`font-mono shrink-0 ${
                        active ? 'text-[#ECEAE3]' : 'text-[#8A6D46]'
                      }`}
                    >
                      {zone.code}
                    </span>
                  </button>
                );
              })}
            </div>
          </div>
        </div>
      </div>

      {/* Fullscreen Blueprint Modal */}
      {zoomOpen && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label="Vista ampliada de plano original Piso 11"
          className="fixed inset-0 z-50 flex flex-col justify-between bg-[#111210]/96 p-4 text-[#F5F4F0] sm:p-8"
        >
          <div className="flex items-center justify-between border-b border-[#F5F4F0]/15 pb-4">
            <span className="font-mono text-xs">
              Plano Original · Burgos 80 · Piso 11 — Oficina 1101 · 228 m²
            </span>
            <button
              type="button"
              onClick={() => setZoomOpen(false)}
              aria-label="Cerrar plano ampliado"
              className="inline-flex h-11 w-11 items-center justify-center border border-[#F5F4F0]/20 text-[#F5F4F0] hover:border-[#F5F4F0]"
            >
              <X className="h-5 w-5" />
            </button>
          </div>
          <div className="my-4 flex flex-1 items-center justify-center bg-[#FFFFFF] p-4 sm:p-8">
            {renderInteractiveBlueprint(true)}
          </div>
          <div className="flex flex-wrap items-center justify-between gap-4 border-t border-[#F5F4F0]/15 pt-4 text-xs text-[#F5F4F0]/80">
            <span>
              Recinto seleccionado: {selectedZone.code} — {selectedZone.name}
            </span>
            <div className="flex items-center gap-3">
              <button
                type="button"
                onClick={handleDownloadBlueprint}
                className="inline-flex min-h-[44px] items-center gap-2 border border-[#F5F4F0]/30 px-4 py-2 text-xs font-medium text-[#F5F4F0]"
              >
                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                <span>Descargar PNG</span>
              </button>
              <button
                type="button"
                onClick={handleDownloadTechnicalSheet}
                className="inline-flex min-h-[44px] items-center gap-2 bg-[#F5F4F0] px-4 py-2 text-xs font-medium text-[#111210]"
              >
                <Download className="h-3.5 w-3.5" aria-hidden="true" />
                <span>Descargar ficha técnica</span>
              </button>
            </div>
          </div>
        </div>
      )}
    </section>
  );
}
