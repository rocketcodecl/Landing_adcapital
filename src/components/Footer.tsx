import { useState } from 'react';
import { X } from 'lucide-react';
import { BURGOS_80_DATA } from '../data/burgos80';

export function Footer() {
  const [privacyOpen, setPrivacyOpen] = useState(false);

  return (
    <footer className="bg-[#111210] py-12 text-[#F5F4F0]">
      <div className="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div className="grid grid-cols-1 gap-8 border-b border-[#F5F4F0]/15 pb-8 md:grid-cols-12">
          <div className="md:col-span-5">
            <p className="font-display text-xl font-semibold tracking-tight">
              AD CAPITAL
            </p>
            <p className="mt-3 max-w-sm text-[15px] leading-relaxed text-[#F5F4F0]/80">
              Comercialización de activos de oficinas corporativas en Santiago de Chile.
            </p>
          </div>

          <div className="md:col-span-4">
            <p className="text-xs font-medium text-[#F5F4F0]/60">Inmueble</p>
            <p className="mt-2 text-sm text-[#F5F4F0]">
              {BURGOS_80_DATA.propertyName} — {BURGOS_80_DATA.unitLabel}
            </p>
            <p className="mt-1 text-xs text-[#F5F4F0]/70">
              {BURGOS_80_DATA.address}
            </p>
          </div>

          <div className="md:col-span-3">
            <p className="text-xs font-medium text-[#F5F4F0]/60">Navegación</p>
            <ul className="mt-2 space-y-2 text-xs text-[#F5F4F0]/80">
              <li>
                <a href="#inmueble" className="hover:text-[#FFFFFF]">
                  El Inmueble
                </a>
              </li>
              <li>
                <a href="#superficies" className="hover:text-[#FFFFFF]">
                  Superficies y Especificaciones
                </a>
              </li>
              <li>
                <a href="#interiores" className="hover:text-[#FFFFFF]">
                  Espacios Interiores
                </a>
              </li>
              <li>
                <a href="#planos" className="hover:text-[#FFFFFF]">
                  Planos Piso 11
                </a>
              </li>
              <li>
                <a href="#contacto" className="hover:text-[#FFFFFF]">
                  Contacto Comercial
                </a>
              </li>
            </ul>
          </div>
        </div>

        <div className="mt-8 flex flex-wrap items-center justify-between gap-4 text-xs text-[#F5F4F0]/60">
          <p>© {new Date().getFullYear()} AD Capital. Todos los derechos reservados.</p>
          <div className="flex items-center gap-6">
            <button
              type="button"
              onClick={() => setPrivacyOpen(true)}
              className="underline underline-offset-4 hover:text-[#F5F4F0]"
            >
              Privacidad y tratamiento de datos
            </button>
          </div>
        </div>
      </div>

      {privacyOpen && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label="Política de privacidad y tratamiento de datos"
          className="fixed inset-0 z-50 flex items-center justify-center bg-[#111210]/85 p-4"
        >
          <div className="w-full max-w-lg border border-[#111210]/20 bg-[#F5F4F0] p-6 text-[#111210] sm:p-8">
            <div className="flex items-start justify-between gap-4 border-b border-[#111210]/12 pb-4">
              <h3 className="font-display text-xl font-medium">
                Privacidad y tratamiento de datos
              </h3>
              <button
                type="button"
                onClick={() => setPrivacyOpen(false)}
                aria-label="Cerrar aviso legal"
                className="inline-flex h-10 w-10 items-center justify-center text-[#111210]"
              >
                <X className="h-5 w-5" />
              </button>
            </div>
            <div className="mt-4 space-y-3 text-sm leading-relaxed text-[#565651]">
              <p>
                Los antecedentes proporcionados a través del formulario comercial de Burgos 80 son utilizados exclusivamente por AD Capital para atender consultas de arriendo corporativo, entregar fichas técnicas y coordinar visitas.
              </p>
              <p>
                En la implementación productiva definitiva, los scripts de medición y consentimiento se activarán conforme a las preferencias de privacidad configuradas en el administrador del sitio.
              </p>
            </div>
            <div className="mt-6 flex justify-end">
              <button
                type="button"
                onClick={() => setPrivacyOpen(false)}
                className="min-h-[44px] bg-[#111210] px-5 py-2.5 text-xs font-medium text-[#F5F4F0]"
              >
                Entendido
              </button>
            </div>
          </div>
        </div>
      )}
    </footer>
  );
}
