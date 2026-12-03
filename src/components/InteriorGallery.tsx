import { useEffect, useState } from 'react';
import { ArrowLeft, ArrowRight, Maximize2, X } from 'lucide-react';
import { BURGOS_80_DATA, type GalleryItem } from '../data/burgos80';

export function InteriorGallery() {
  const [activeIndex, setActiveIndex] = useState<number | null>(null);
  const items = BURGOS_80_DATA.gallery;

  useEffect(() => {
    if (activeIndex === null) return;

    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setActiveIndex(null);
      } else if (event.key === 'ArrowRight') {
        setActiveIndex((prev) =>
          prev === null ? null : (prev + 1) % items.length
        );
      } else if (event.key === 'ArrowLeft') {
        setActiveIndex((prev) =>
          prev === null ? null : (prev - 1 + items.length) % items.length
        );
      }
    };

    window.addEventListener('keydown', onKeyDown);
    return () => window.removeEventListener('keydown', onKeyDown);
  }, [activeIndex, items.length]);

  const activeItem: GalleryItem | null =
    activeIndex !== null ? items[activeIndex] : null;

  return (
    <section
      id="interiores"
      className="border-b border-[#111210]/12 bg-[#F5F4F0] py-12 lg:py-16"
    >
      <div className="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div className="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span className="font-mono text-xs text-[#565651]">
            03. Espacios Interiores
          </span>
          <span className="text-xs text-[#565651]">
            Fotografía de recinto · Vista ampliable
          </span>
        </div>

        <div className="mb-8 grid grid-cols-1 items-end gap-6 lg:grid-cols-12">
          <div className="lg:col-span-7">
            <h2 className="font-display text-3xl font-medium tracking-tight text-[#111210] sm:text-4xl [text-wrap:balance]">
              Recintos habilitados con secuencia espacial funcional.
            </h2>
          </div>
          <div className="lg:col-span-5 lg:text-right">
            <p className="text-[15px] leading-relaxed text-[#565651]">
              Seleccione cualquier fotografía para inspeccionarla a pantalla completa. Las imágenes se administran dinámicamente desde el módulo privado.
            </p>
          </div>
        </div>

        {/* Dynamic 3-per-row Compact Architectural Gallery */}
        <div className="grid grid-cols-1 gap-6 md:grid-cols-3 lg:gap-8">
          {items.map((item, idx) => (
            <article key={item.id} className="group flex flex-col">
              <button
                type="button"
                onClick={() => setActiveIndex(idx)}
                className="relative block w-full overflow-hidden bg-[#ECEAE3] text-left focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#1E3A2F]"
                aria-label={`Ampliar imagen: ${item.title}`}
              >
                <div className="relative aspect-[4/3] w-full overflow-hidden">
                  <img
                    src={item.image}
                    alt={item.alt}
                    referrerPolicy="no-referrer"
                    className="h-full w-full object-cover transition-transform duration-500 ease-out group-hover:scale-[1.02]"
                  />
                  <div className="absolute right-3 bottom-3 flex h-9 w-9 items-center justify-center bg-[#111210]/80 text-[#F5F4F0] opacity-0 transition-opacity duration-200 group-hover:opacity-100">
                    <Maximize2 className="h-4 w-4" aria-hidden="true" />
                  </div>
                </div>
              </button>

              <div className="mt-3.5 flex flex-1 flex-col border-t border-[#111210]/12 pt-3">
                <div className="flex items-baseline justify-between gap-2">
                  <div className="flex items-baseline gap-2.5">
                    <span className="font-mono text-xs text-[#8A6D46]">
                      {item.index}
                    </span>
                    <h3 className="font-display text-lg font-medium text-[#111210]">
                      {item.title}
                    </h3>
                  </div>
                </div>
                <p className="mt-1 text-xs font-mono text-[#565651]">
                  {item.program}
                </p>
                <p className="mt-2 text-[15px] leading-relaxed text-[#565651]">
                  {item.description}
                </p>
              </div>
            </article>
          ))}
        </div>
      </div>

      {/* Fullscreen Architectural Lightbox */}
      {activeItem && activeIndex !== null && (
        <div
          role="dialog"
          aria-modal="true"
          aria-label={`Galería ampliada: ${activeItem.title}`}
          className="fixed inset-0 z-50 flex flex-col justify-between bg-[#111210]/96 p-4 text-[#F5F4F0] sm:p-8"
        >
          <div className="flex items-center justify-between border-b border-[#F5F4F0]/15 pb-4">
            <div className="flex items-center gap-3 text-sm">
              <span className="font-mono text-[#8A6D46] tabular-nums">
                {activeItem.index} / 0{items.length}
              </span>
              <span aria-hidden="true">·</span>
              <span>{activeItem.title}</span>
            </div>

            <button
              type="button"
              onClick={() => setActiveIndex(null)}
              aria-label="Cerrar vista ampliada"
              className="inline-flex h-11 w-11 items-center justify-center border border-[#F5F4F0]/20 text-[#F5F4F0] transition-colors hover:border-[#F5F4F0]"
            >
              <X className="h-5 w-5" />
            </button>
          </div>

          <div className="relative my-4 flex flex-1 items-center justify-center overflow-hidden">
            <img
              src={activeItem.image}
              alt={activeItem.alt}
              referrerPolicy="no-referrer"
              className="max-h-[72vh] w-auto max-w-full object-contain"
            />
          </div>

          <div className="flex flex-wrap items-center justify-between gap-4 border-t border-[#F5F4F0]/15 pt-4">
            <p className="max-w-2xl text-[15px] text-[#F5F4F0]/85">
              {activeItem.description}
            </p>
            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={() =>
                  setActiveIndex((activeIndex - 1 + items.length) % items.length)
                }
                aria-label="Fotografía anterior"
                className="inline-flex min-h-[44px] items-center gap-2 border border-[#F5F4F0]/25 px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors hover:border-[#F5F4F0]"
              >
                <ArrowLeft className="h-4 w-4" aria-hidden="true" />
                <span>Anterior</span>
              </button>
              <button
                type="button"
                onClick={() => setActiveIndex((activeIndex + 1) % items.length)}
                aria-label="Fotografía siguiente"
                className="inline-flex min-h-[44px] items-center gap-2 border border-[#F5F4F0]/25 px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors hover:border-[#F5F4F0]"
              >
                <span>Siguiente</span>
                <ArrowRight className="h-4 w-4" aria-hidden="true" />
              </button>
            </div>
          </div>
        </div>
      )}
    </section>
  );
}
