import { useCallback, useEffect, useRef, useState } from 'react';
import {
  APIProvider,
  APILoadingStatus,
  AdvancedMarker,
  InfoWindow,
  Map as GoogleMap,
  Pin,
  useAdvancedMarkerRef,
  useApiLoadingStatus,
  useMap,
  useMapsLibrary,
} from '@vis.gl/react-google-maps';
import { ExternalLink, MapPin } from 'lucide-react';
import { BURGOS_80_DATA, type ConnectivityQuery } from '../data/burgos80';

interface ResolvedPlace {
  id: string;
  label: string;
  category: string;
  contextNote: string;
  displayName: string;
  formattedAddress: string;
  location: { lat: number; lng: number };
  googleMapsURI?: string;
}

const DEFAULT_FALLBACK_VIEW = { lat: -33.414, lng: -70.592 };

function PlaceMarker({
  place,
  isSelected,
  isPrimary,
  onSelect,
  onClose,
}: {
  place: ResolvedPlace;
  isSelected: boolean;
  isPrimary: boolean;
  onSelect: (id: string) => void;
  onClose: () => void;
}) {
  const [markerRef, marker] = useAdvancedMarkerRef();

  return (
    <>
      <AdvancedMarker
        ref={markerRef}
        position={place.location}
        title={place.displayName}
        onClick={() => onSelect(place.id)}
      >
        <Pin
          background={isPrimary ? '#1E3A2F' : isSelected ? '#111210' : '#FFFFFF'}
          borderColor={isPrimary ? '#111210' : '#1E3A2F'}
          glyphColor={isPrimary || isSelected ? '#F5F4F0' : '#111210'}
          scale={isPrimary ? 1.25 : 1.0}
        />
      </AdvancedMarker>

      {isSelected && marker && (
        <InfoWindow anchor={marker} maxWidth={260} onCloseClick={onClose}>
          <div className="p-1 text-[#111210]">
            <p className="font-mono text-[10px] tracking-wider text-[#8A6D46]">
              {place.category}
            </p>
            <p className="mt-0.5 text-sm font-semibold">{place.displayName}</p>
            <p className="mt-1 text-xs text-[#565651]">
              {place.formattedAddress}
            </p>
            {place.googleMapsURI && (
              <a
                href={place.googleMapsURI}
                target="_blank"
                rel="noopener noreferrer"
                className="mt-2 inline-flex items-center gap-1 text-xs font-medium text-[#1E3A2F] underline underline-offset-2"
              >
                <span>Ver en Google Maps</span>
                <ExternalLink className="h-3 w-3" aria-hidden="true" />
              </a>
            )}
          </div>
        </InfoWindow>
      )}
    </>
  );
}

function BurgosMapContent({
  selectedId,
  onSelect,
  onPlacesResolved,
  onResolveError,
}: {
  selectedId: string | null;
  onSelect: (id: string | null) => void;
  onPlacesResolved: (places: Record<string, ResolvedPlace>) => void;
  onResolveError: (msg: string | null) => void;
}) {
  const map = useMap();
  const placesLib = useMapsLibrary('places');
  const loadingStatus = useApiLoadingStatus();

  const [resolvedMap, setResolvedMap] = useState<Record<string, ResolvedPlace>>(
    {}
  );
  const lastFetchedKeyRef = useRef<string | null>(null);
  const inFlightRef = useRef(false);
  const onResolvedRef = useRef(onPlacesResolved);
  const onErrorRef = useRef(onResolveError);

  useEffect(() => {
    onResolvedRef.current = onPlacesResolved;
    onErrorRef.current = onResolveError;
  }, [onPlacesResolved, onResolveError]);

  const requestKey = BURGOS_80_DATA.connectivityQueries
    .map((q) => q.textQuery)
    .join('|');

  useEffect(() => {
    if (!placesLib || !map) return;
    if (lastFetchedKeyRef.current === requestKey || inFlightRef.current) return;

    let cancelled = false;
    inFlightRef.current = true;

    const resolveAll = async () => {
      try {
        const results: Record<string, ResolvedPlace> = {};
        const entries = await Promise.all(
          BURGOS_80_DATA.connectivityQueries.map(
            async (q: ConnectivityQuery) => {
              const { places } = await placesLib.Place.searchByText({
                textQuery: q.textQuery,
                fields: [
                  'displayName',
                  'formattedAddress',
                  'location',
                  'googleMapsURI',
                ],
                language: 'es',
                region: 'CL',
                maxResultCount: 1,
              });
              const top = places?.[0];
              if (!top || !top.location) return null;
              return {
                id: q.id,
                label: q.label,
                category: q.category,
                contextNote: q.contextNote,
                displayName: top.displayName ?? q.label,
                formattedAddress: top.formattedAddress ?? '',
                location: {
                  lat: top.location.lat(),
                  lng: top.location.lng(),
                },
                googleMapsURI: top.googleMapsURI ?? undefined,
              } as ResolvedPlace;
            }
          )
        );

        if (cancelled) return;

        for (const entry of entries) {
          if (entry) results[entry.id] = entry;
        }

        lastFetchedKeyRef.current = requestKey;
        setResolvedMap(results);
        onResolvedRef.current(results);
        onErrorRef.current(null);

        const primary = results['burgos80'];
        if (primary) {
          map.panTo(primary.location);
          map.setZoom(16);
        }
      } catch (err: unknown) {
        if (cancelled) return;
        lastFetchedKeyRef.current = requestKey;
        const message =
          err instanceof Error
            ? err.message
            : 'No fue posible resolver las ubicaciones en Google Maps.';
        onErrorRef.current(message);
      } finally {
        inFlightRef.current = false;
      }
    };

    void resolveAll();

    return () => {
      cancelled = true;
    };
  }, [placesLib, map, requestKey]);

  useEffect(() => {
    if (!map || !selectedId) return;
    const target = resolvedMap[selectedId];
    if (target) {
      map.panTo(target.location);
      map.setZoom(selectedId === 'burgos80' ? 16 : 15);
    }
  }, [map, selectedId, resolvedMap]);

  if (
    loadingStatus === APILoadingStatus.FAILED ||
    loadingStatus === APILoadingStatus.AUTH_FAILURE
  ) {
    return (
      <div className="flex h-full w-full flex-col items-center justify-center bg-[#ECEAE3] p-6 text-center">
        <MapPin className="h-6 w-6 text-[#565651]" aria-hidden="true" />
        <p className="mt-3 text-sm font-medium text-[#111210]">
          Mapa temporalmente no disponible
        </p>
        <p className="mt-1 max-w-sm text-xs text-[#565651]">
          Verifique la conexión o cuota de Google Maps Platform. Referencia: Calle Burgos 80, Las Condes, Santiago.
        </p>
      </div>
    );
  }

  return (
    <GoogleMap
      defaultCenter={DEFAULT_FALLBACK_VIEW}
      defaultZoom={15}
      mapId="DEMO_MAP_ID"
      gestureHandling="cooperative"
      streetViewControl={false}
      mapTypeControl={false}
      internalUsageAttributionIds={['gmp_mcp_codeassist_v1_aistudio']}
      className="h-full w-full"
    >
      {Object.values(resolvedMap).map((place) => (
        <PlaceMarker
          key={place.id}
          place={place}
          isPrimary={place.id === 'burgos80'}
          isSelected={selectedId === place.id}
          onSelect={(id) => onSelect(id)}
          onClose={() => onSelect(null)}
        />
      ))}
    </GoogleMap>
  );
}

export function LocationConnectivity() {
  const apiKey = import.meta.env.VITE_GOOGLE_MAPS_API_KEY as string | undefined;
  const [selectedId, setSelectedId] = useState<string | null>('burgos80');
  const [resolvedPlaces, setResolvedPlaces] = useState<
    Record<string, ResolvedPlace>
  >({});
  const [resolveError, setResolveError] = useState<string | null>(null);

  const handlePlacesResolved = useCallback(
    (places: Record<string, ResolvedPlace>) => {
      setResolvedPlaces(places);
    },
    []
  );

  const selectedResolved = selectedId ? resolvedPlaces[selectedId] : undefined;

  return (
    <section
      id="ubicacion"
      className="border-b border-[#111210]/12 bg-[#F5F4F0] py-12 lg:py-16"
    >
      <div className="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div className="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span className="font-mono text-xs text-[#565651]">
            05. Ubicación y Conectividad
          </span>
          <span className="text-xs text-[#565651]">
            Calle Burgos 80, Las Condes
          </span>
        </div>

        <div className="grid grid-cols-1 items-stretch gap-10 lg:grid-cols-12">
          {/* Interactive Google Map Container */}
          <div className="lg:col-span-7">
            <div className="border border-[#111210]/15 bg-[#FFFFFF] p-3 sm:p-4">
              <div className="h-[400px] w-full overflow-hidden bg-[#ECEAE3] lg:h-[500px]">
                {apiKey ? (
                  <APIProvider
                    apiKey={apiKey}
                    language="es"
                    region="CL"
                    libraries={['places', 'marker']}
                  >
                    <BurgosMapContent
                      selectedId={selectedId}
                      onSelect={setSelectedId}
                      onPlacesResolved={handlePlacesResolved}
                      onResolveError={setResolveError}
                    />
                  </APIProvider>
                ) : (
                  <div className="flex h-full w-full flex-col items-center justify-center p-6 text-center">
                    <MapPin className="h-6 w-6 text-[#565651]" aria-hidden="true" />
                    <p className="mt-3 text-sm font-medium text-[#111210]">
                      Google Maps pendiente de clave API
                    </p>
                    <p className="mt-1 max-w-sm text-xs text-[#565651]">
                      Configure VITE_GOOGLE_MAPS_API_KEY para visualizar el mapa interactivo de Calle Burgos 80.
                    </p>
                  </div>
                )}
              </div>

              <div className="mt-3 flex flex-wrap items-center justify-between gap-2 text-xs text-[#565651]">
                <span>
                  {selectedResolved
                    ? `${selectedResolved.displayName} — ${selectedResolved.formattedAddress}`
                    : 'Entorno corporativo · Las Condes, Santiago'}
                </span>
                {selectedResolved?.googleMapsURI && (
                  <a
                    href={selectedResolved.googleMapsURI}
                    target="_blank"
                    rel="noopener noreferrer"
                    className="inline-flex items-center gap-1 font-medium text-[#1E3A2F] hover:underline"
                  >
                    <span>Abrir en Google Maps</span>
                    <ExternalLink className="h-3 w-3" aria-hidden="true" />
                  </a>
                )}
              </div>
              {resolveError && (
                <p className="mt-2 text-xs text-[#9A3412]">{resolveError}</p>
              )}
            </div>
          </div>

          {/* Connectivity & Surroundings Detail */}
          <div className="flex flex-col justify-between lg:col-span-5">
            <div>
              <h2 className="font-display text-3xl font-medium tracking-tight text-[#111210] sm:text-4xl [text-wrap:balance]">
                Conectividad directa en el corredor Apoquindo.
              </h2>
              <p className="mt-4 text-[17px] leading-relaxed text-[#565651]">
                Ubicado en Calle Burgos 80, comuna de Las Condes, con acceso inmediato a Avenida Apoquindo y conectividad mediante Línea 1 de Metro a través de las estaciones Alcántara y Escuela Militar.
              </p>

              <div className="mt-6 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
                {BURGOS_80_DATA.connectivityQueries.map((point) => {
                  const selected = point.id === selectedId;
                  const resolved = resolvedPlaces[point.id];
                  return (
                    <button
                      key={point.id}
                      type="button"
                      onClick={() => setSelectedId(point.id)}
                      className={`flex min-h-[60px] w-full items-start justify-between gap-4 px-4 py-3.5 text-left transition-colors ${
                        selected ? 'bg-[#FFFFFF]' : 'hover:bg-[#FFFFFF]/60'
                      }`}
                    >
                      <div>
                        <p className="text-[15px] font-medium text-[#111210]">
                          {resolved?.displayName ?? point.label}
                        </p>
                        <p className="mt-1 text-sm text-[#565651]">
                          {resolved?.formattedAddress || point.contextNote}
                        </p>
                      </div>
                      <span className="font-mono text-xs text-[#8A6D46] whitespace-nowrap shrink-0">
                        {point.category}
                      </span>
                    </button>
                  );
                })}
              </div>
            </div>

            <p className="mt-5 text-sm text-[#565651]">
              Seleccione cualquier punto de conectividad para centrar el mapa de Google y consultar su dirección verificada.
            </p>
          </div>
        </div>
      </div>
    </section>
  );
}
