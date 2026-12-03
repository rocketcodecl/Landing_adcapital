import { BURGOS_80_DATA } from '../data/burgos80';

export function SurfacesSpecs() {
  const keyFigures = [
    {
      figure: '228',
      unit: 'm²',
      label: 'Superficie útil',
      detail: 'Planta continua habilitada',
    },
    {
      figure: '11',
      unit: 'Piso',
      label: 'Oficina 1101',
      detail: 'Altura corporativa con luz natural',
    },
    {
      figure: '06',
      unit: 'Unidades',
      label: 'Estacionamientos',
      detail: 'Dotación asignada al inmueble',
    },
    {
      figure: '01',
      unit: 'Unidad',
      label: 'Bodega',
      detail: 'Almacenamiento complementario',
    },
  ];

  return (
    <section
      id="superficies"
      className="border-b border-[#111210]/12 bg-[#FFFFFF] py-12 lg:py-16"
    >
      <div className="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div className="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span className="font-mono text-xs text-[#565651]">
            02. Superficies y Antecedentes Técnicos
          </span>
          <span className="text-xs text-[#565651]">
            Ficha técnica documentada
          </span>
        </div>

        {/* Graphic Surface Numerals */}
        <div className="grid grid-cols-2 border-b border-[#111210]/12 pb-10 md:grid-cols-4">
          {keyFigures.map((item, idx) => (
            <div
              key={item.label}
              className={`py-3 ${
                idx > 0 ? 'md:border-l md:border-[#111210]/12 md:pl-8' : ''
              } ${idx % 2 === 1 ? 'border-l border-[#111210]/12 pl-6 md:pl-8' : 'pr-6'}`}
            >
              <div className="flex items-baseline gap-2">
                <span className="font-display text-5xl font-medium tracking-tight text-[#111210] tabular-nums sm:text-6xl lg:text-7xl">
                  {item.figure}
                </span>
                <span className="font-mono text-sm text-[#8A6D46]">
                  {item.unit}
                </span>
              </div>
              <p className="mt-2.5 text-[15px] font-medium text-[#111210]">
                {item.label}
              </p>
              <p className="mt-0.5 text-sm text-[#565651]">{item.detail}</p>
            </div>
          ))}
        </div>

        {/* Technical & Commercial Ledgers */}
        <div className="mt-10 grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
          <div className="lg:col-span-6">
            <h3 className="font-display text-xl font-medium text-[#111210]">
              Antecedentes confirmados del inmueble
            </h3>
            <p className="mt-2 text-[15px] text-[#565651]">
              Especificaciones verificadas según ficha inmobiliaria original de Burgos 80.
            </p>
            <dl className="mt-5 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
              {BURGOS_80_DATA.confirmedSpecs.map((spec) => (
                <div
                  key={spec.label}
                  className="grid grid-cols-1 gap-1 py-3.5 sm:grid-cols-12 sm:gap-4"
                >
                  <dt className="text-sm font-medium text-[#565651] sm:col-span-5">
                    {spec.label}
                  </dt>
                  <dd className="text-[15px] font-medium text-[#111210] tabular-nums sm:col-span-7">
                    {spec.value}
                  </dd>
                </div>
              ))}
            </dl>
          </div>

          <div className="lg:col-span-6">
            <h3 className="font-display text-xl font-medium text-[#111210]">
              Condiciones comerciales y disponibilidad
            </h3>
            <p className="mt-2 text-[15px] text-[#565651]">
              Los valores económicos y plazos contractuales se informan directamente en proceso de evaluación comercial, sin estimaciones publicadas.
            </p>
            <dl className="mt-5 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
              {BURGOS_80_DATA.commercialDisclosure.map((item) => (
                <div
                  key={item.label}
                  className="grid grid-cols-1 gap-1 py-3.5 sm:grid-cols-12 sm:gap-4"
                >
                  <dt className="text-sm font-medium text-[#565651] sm:col-span-5">
                    {item.label}
                  </dt>
                  <dd className="text-[15px] text-[#565651] sm:col-span-7">
                    {item.value}
                  </dd>
                </div>
              ))}
            </dl>
            <div className="mt-6 flex flex-wrap items-center justify-between gap-4 bg-[#F5F4F0] p-5">
              <p className="max-w-sm text-sm leading-relaxed text-[#565651]">
                ¿Evalúa este activo para un cliente corporativo o requerimiento directo? Solicite condiciones vigentes y respaldo técnico.
              </p>
              <a
                href="#contacto"
                className="inline-flex min-h-[44px] items-center justify-center bg-[#1E3A2F] px-5 py-2.5 text-sm font-medium text-[#F5F4F0] transition-colors duration-150 hover:bg-[#142820] whitespace-nowrap shrink-0"
              >
                Consultar condiciones
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
