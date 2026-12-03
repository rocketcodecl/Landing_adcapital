import { useEffect, useRef, useState } from 'react';
import { ArrowDownRight, Pause, Play } from 'lucide-react';
import { BURGOS_80_DATA } from '../data/burgos80';

export function HeroVideo() {
  const videoRef = useRef<HTMLVideoElement | null>(null);
  const [isPlaying, setIsPlaying] = useState(true);
  const [videoFailed, setVideoFailed] = useState(false);

  useEffect(() => {
    const videoEl = videoRef.current;
    if (!videoEl) return;

    const prefersReducedMotion = window.matchMedia(
      '(prefers-reduced-motion: reduce)'
    ).matches;

    if (prefersReducedMotion) {
      videoEl.pause();
      setIsPlaying(false);
      return;
    }

    videoEl.muted = true;
    const playPromise = videoEl.play();
    if (playPromise !== undefined) {
      playPromise
        .then(() => {
          setIsPlaying(true);
        })
        .catch(() => {
          setIsPlaying(false);
        });
    }
  }, []);

  const togglePlayback = () => {
    const videoEl = videoRef.current;
    if (!videoEl || videoFailed) return;

    if (videoEl.paused) {
      videoEl
        .play()
        .then(() => setIsPlaying(true))
        .catch(() => setIsPlaying(false));
    } else {
      videoEl.pause();
      setIsPlaying(false);
    }
  };

  return (
    <section
      id="portada"
      className="relative flex min-h-[calc(100svh-4rem)] w-full flex-col justify-between overflow-hidden bg-[#111210] text-[#F5F4F0]"
    >
      {/* Background Video or Fallback Poster */}
      <div className="absolute inset-0">
        {!videoFailed ? (
          <video
            ref={videoRef}
            className="h-full w-full object-cover object-center"
            autoPlay
            muted
            loop
            playsInline
            preload="auto"
            poster={BURGOS_80_DATA.video.poster}
            onPlay={() => setIsPlaying(true)}
            onPause={() => setIsPlaying(false)}
            onError={() => setVideoFailed(true)}
          >
            <source src={BURGOS_80_DATA.video.webm} type="video/webm" />
            <source src={BURGOS_80_DATA.video.mp4} type="video/mp4" />
          </video>
        ) : (
          <img
            src={BURGOS_80_DATA.video.poster}
            alt="Vista interior de oficinas habilitadas en Burgos 80"
            referrerPolicy="no-referrer"
            className="h-full w-full object-cover object-center"
          />
        )}

        {/* Measured Contrast Scrim */}
        <div
          aria-hidden="true"
          className="absolute inset-0 bg-gradient-to-t from-[#111210]/90 via-[#111210]/45 to-[#111210]/50"
        />
      </div>

      {/* Top Editorial Coordinate Strip */}
      <div className="relative z-10 mx-auto flex w-full max-w-[1440px] flex-wrap items-center justify-between gap-4 border-b border-[#F5F4F0]/15 px-6 py-5 lg:px-12">
        <div className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs tracking-wide text-[#F5F4F0]/85">
          <span>{BURGOS_80_DATA.operationType}</span>
          <span aria-hidden="true">·</span>
          <span>{BURGOS_80_DATA.address}</span>
          <span aria-hidden="true">·</span>
          <span className="font-mono">{BURGOS_80_DATA.unitLabel}</span>
        </div>

        <span className="text-xs text-[#F5F4F0]/75">
          {BURGOS_80_DATA.video.statusNote}
        </span>
      </div>

      {/* Main Architectural Typography */}
      <div className="relative z-10 mx-auto w-full max-w-[1440px] px-6 pb-10 pt-20 lg:px-12 lg:pb-14">
        <div className="grid grid-cols-1 items-end gap-10 lg:grid-cols-12">
          <div className="lg:col-span-8">
            <p className="mb-3 font-mono text-xs tracking-wider text-[#F5F4F0]/80">
              PISO 11 — OFICINA 1101
            </p>
            <h1 className="font-display text-5xl leading-[0.95] font-medium tracking-tight text-[#F5F4F0] sm:text-7xl lg:text-[6.25rem] [text-wrap:balance]">
              Burgos 80
            </h1>
            <p className="mt-5 max-w-xl text-base leading-relaxed text-[#F5F4F0]/90 sm:text-lg">
              Oficina corporativa habilitada con terminaciones de primer nivel,
              6 estacionamientos y 1 bodega en el eje Apoquindo.
            </p>
          </div>

          <div className="flex flex-col items-start justify-end border-t border-[#F5F4F0]/20 pt-6 lg:col-span-4 lg:items-end lg:border-t-0 lg:pt-0 lg:text-right">
            <span className="text-xs tracking-wide text-[#F5F4F0]/75">
              Superficie habilitada
            </span>
            <p className="mt-1 font-display text-5xl font-medium tracking-tight text-[#F5F4F0] tabular-nums sm:text-6xl">
              228 m²
            </p>
            <p className="mt-1 font-mono text-xs text-[#F5F4F0]/80 tabular-nums">
              6 estacionamientos · 1 bodega
            </p>
          </div>
        </div>

        {/* Bottom Controls Strip */}
        <div className="mt-10 flex flex-wrap items-center justify-between gap-4 border-t border-[#F5F4F0]/20 pt-6">
          <div className="flex items-center gap-4">
            <button
              type="button"
              onClick={togglePlayback}
              disabled={videoFailed}
              aria-label={
                isPlaying ? 'Pausar video de portada' : 'Reproducir video de portada'
              }
              className="inline-flex min-h-[44px] items-center gap-2.5 border border-[#F5F4F0]/30 bg-[#111210]/50 px-4 py-2 text-xs font-medium text-[#F5F4F0] transition-colors duration-150 hover:border-[#F5F4F0] hover:bg-[#111210]/80 disabled:opacity-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F5F4F0]"
            >
              {isPlaying ? (
                <>
                  <Pause className="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Pausar video</span>
                </>
              ) : (
                <>
                  <Play className="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Reproducir video</span>
                </>
              )}
            </button>
            <span className="hidden text-xs text-[#F5F4F0]/70 sm:inline">
              {videoFailed
                ? 'Mostrando imagen de respaldo'
                : isPlaying
                  ? 'Reproducción automática activa'
                  : 'Reproducción pausada'}
            </span>
          </div>

          <div className="flex flex-wrap items-center gap-6">
            <a
              href="#planos"
              className="inline-flex min-h-[44px] items-center text-xs font-medium text-[#F5F4F0]/85 transition-colors hover:text-[#F5F4F0] hover:underline hover:underline-offset-4"
            >
              Revisar planta Piso 11
            </a>
            <a
              href="#contacto"
              className="inline-flex min-h-[44px] items-center gap-2 bg-[#F5F4F0] px-5 py-2.5 text-xs font-medium text-[#111210] transition-colors duration-150 hover:bg-[#ECEAE3] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#F5F4F0]"
            >
              <span>Solicitar antecedentes y visita</span>
              <ArrowDownRight className="h-3.5 w-3.5" aria-hidden="true" />
            </a>
          </div>
        </div>
      </div>
    </section>
  );
}
