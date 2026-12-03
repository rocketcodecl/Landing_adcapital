import { BURGOS_80_DATA } from '../data/burgos80';

export function PropertyPresentation() {
  return (
    <section
      id="inmueble"
      className="border-b border-[#111210]/12 bg-[#F5F4F0] py-12 lg:py-16"
    >
      <div className="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div className="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span className="font-mono text-xs text-[#565651]">
            01. Presentación del Inmueble
          </span>
          <span className="text-xs text-[#565651]">
            Las Condes · Eje Apoquindo
          </span>
        </div>

        <div className="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-12 lg:gap-14">
          {/* Editorial Thesis Column */}
          <div className="flex flex-col justify-between lg:col-span-6">
            <div>
              <h2 className="font-display text-3xl leading-[1.12] font-medium tracking-tight text-[#111210] sm:text-4xl lg:text-[2.75rem] [text-wrap:balance]">
                {BURGOS_80_DATA.fitoutHeadline}
              </h2>

              <p className="mt-6 max-w-prose text-[17px] leading-relaxed text-[#111210]/90 sm:text-lg">
                {BURGOS_80_DATA.fitoutNarrative}
              </p>

              <p className="mt-4 max-w-prose text-base leading-relaxed text-[#565651] sm:text-[17px]">
                {BURGOS_80_DATA.secondaryNarrative}
              </p>
            </div>

            {/* Quiet Architectural Program Strip */}
            <div className="mt-8 border-t border-[#111210]/12 pt-6">
              <p className="text-sm font-medium tracking-wide text-[#565651]">
                Programa interior confirmado
              </p>
              <div className="mt-4 grid grid-cols-1 gap-x-8 gap-y-2.5 sm:grid-cols-2">
                {BURGOS_80_DATA.programItems.map((item, idx) => (
                  <div
                    key={item}
                    className="flex items-baseline gap-3 border-b border-[#111210]/8 pb-2 text-[15px] text-[#111210]"
                  >
                    <span className="font-mono text-xs text-[#8A6D46] tabular-nums">
                      0{idx + 1}
                    </span>
                    <span>{item}</span>
                  </div>
                ))}
              </div>
            </div>
          </div>

          {/* Focal Architectural Photograph */}
          <div className="lg:col-span-6">
            <figure className="flex h-full flex-col justify-between">
              <div className="relative h-full min-h-[320px] overflow-hidden bg-[#ECEAE3] lg:min-h-[460px]">
                <img
                  src="/src/assets/images/burgos80_lounge_clean.jpg"
                  alt="Recepción y sala de espera de la Oficina 1101 en Burgos 80"
                  referrerPolicy="no-referrer"
                  className="h-full w-full object-cover object-center lg:h-full"
                />
              </div>
              <figcaption className="mt-3 flex items-center justify-between text-xs text-[#565651]">
                <span>Fig. 01 — Recepción y acceso principal, Oficina 1101</span>
                <span className="font-mono">Piso 11</span>
              </figcaption>
            </figure>
          </div>
        </div>
      </div>
    </section>
  );
}
