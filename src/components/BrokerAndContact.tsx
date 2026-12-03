import { useEffect, useState, type FormEvent } from 'react';
import { Check, FileText } from 'lucide-react';
import { BURGOS_80_DATA } from '../data/burgos80';
import {
  captureAndPersistAttribution,
  trackLeadConversion,
  type AttributionData,
  type PublicTrackingConfig,
} from '../lib/campaignTracking';

type ProfileType = 'Broker inmobiliario' | 'Empresa interesada';
type InquiryReason =
  | 'Solicitar información'
  | 'Consultar condiciones comerciales'
  | 'Coordinar visita';
type MoveTimeline = 'Menos de 3 meses' | '3-6 meses' | 'Más de 6 meses';

interface CapturedLeadConfirmation {
  leadId: string;
  oficina: string;
  estado: string;
  property: string;
  submittedAt: string;
  nombre: string;
  empresa: string;
  cargo: string;
  email: string;
  telefono: string;
  necesidadEspacio: string;
  plazoMudanza: MoveTimeline;
  profile: ProfileType;
  reason: InquiryReason;
  referrer: string;
}

interface BrokerAndContactProps {
  trackingConfig: PublicTrackingConfig;
}

export function BrokerAndContact({ trackingConfig }: BrokerAndContactProps) {
  const [nombre, setNombre] = useState('');
  const [empresa, setEmpresa] = useState('');
  const [cargo, setCargo] = useState('');
  const [email, setEmail] = useState('');
  const [telefono, setTelefono] = useState('');
  const [necesidadEspacio, setNecesidadEspacio] = useState('');
  const [plazoMudanza, setPlazoMudanza] =
    useState<MoveTimeline>('Menos de 3 meses');
  const [profile, setProfile] = useState<ProfileType>('Broker inmobiliario');
  const [reason, setReason] = useState<InquiryReason>('Solicitar información');
  const [mensaje, setMensaje] = useState('');
  const [consentimiento, setConsentimiento] = useState(false);
  const [honeypot, setHoneypot] = useState('');

  const [attribution, setAttribution] = useState<AttributionData>(() =>
    captureAndPersistAttribution()
  );
  const [clientTimestamp, setClientTimestamp] = useState(() =>
    new Date().toISOString()
  );

  const [isSubmitting, setIsSubmitting] = useState(false);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);
  const [confirmedLead, setConfirmedLead] =
    useState<CapturedLeadConfirmation | null>(null);

  useEffect(() => {
    setAttribution(captureAndPersistAttribution());
    setClientTimestamp(new Date().toISOString());
  }, []);

  const handleQuickReasonSelect = (selectedReason: InquiryReason) => {
    setReason(selectedReason);
    setConfirmedLead(null);
    const formSection = document.getElementById('formulario-contacto');
    formSection?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  };

  const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    if (isSubmitting) return;
    setErrorMessage(null);

    if (honeypot.trim().length > 0) {
      setErrorMessage('No fue posible procesar la solicitud.');
      return;
    }

    const cleanNombre = nombre.trim();
    const cleanEmpresa = empresa.trim();
    const cleanCargo = cargo.trim();
    const cleanEmail = email.trim().toLowerCase();
    const cleanTelefono = telefono.trim();
    const cleanNecesidad = necesidadEspacio.trim();

    if (cleanNombre.length < 3) {
      setErrorMessage('Ingrese su nombre y apellido.');
      return;
    }
    if (cleanEmpresa.length < 2) {
      setErrorMessage('Indique el nombre de su empresa o corredora.');
      return;
    }
    if (cleanCargo.length < 2) {
      setErrorMessage('Indique su cargo.');
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(cleanEmail)) {
      setErrorMessage('Ingrese un correo electrónico corporativo válido.');
      return;
    }
    if (!/^[+\d\s()-]{8,25}$/.test(cleanTelefono)) {
      setErrorMessage('Ingrese un teléfono o WhatsApp de contacto válido.');
      return;
    }
    if (cleanNecesidad.length < 1) {
      setErrorMessage('Indique los m² o número de personas que necesitan.');
      return;
    }
    if (!consentimiento) {
      setErrorMessage(
        'Debe autorizar el tratamiento de datos para enviar la consulta.'
      );
      return;
    }

    const freshAttribution = captureAndPersistAttribution();
    setAttribution(freshAttribution);
    const submitTimestamp = new Date().toISOString();
    setClientTimestamp(submitTimestamp);

    setIsSubmitting(true);
    try {
      const response = await fetch('/api/lead', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          nombre: cleanNombre,
          empresa: cleanEmpresa,
          cargo: cleanCargo,
          email: cleanEmail,
          telefono: cleanTelefono,
          necesidad_espacio: cleanNecesidad,
          plazo_mudanza: plazoMudanza,
          perfil: profile,
          motivo: reason,
          mensaje: mensaje.trim(),
          consentimiento,
          company_fax: honeypot,
          utm_source: freshAttribution.utm_source,
          utm_medium: freshAttribution.utm_medium,
          utm_campaign: freshAttribution.utm_campaign,
          utm_content: freshAttribution.utm_content,
          utm_term: freshAttribution.utm_term,
          gclid: freshAttribution.gclid,
          fbclid: freshAttribution.fbclid,
          li_fat_id: freshAttribution.li_fat_id,
          fbc: freshAttribution.fbc,
          fbp: freshAttribution.fbp,
          oficina: trackingConfig.oficinaId,
          page_url: freshAttribution.page_url,
          referrer: freshAttribution.referrer,
          fecha_hora: submitTimestamp,
        }),
      });

      const data = (await response.json()) as {
        ok?: boolean;
        error?: string;
        lead_id?: string;
        oficina?: string;
        estado?: string;
        fecha_hora?: string;
      };

      if (!response.ok || !data.ok || !data.lead_id) {
        setErrorMessage(
          data.error || 'No fue posible registrar la solicitud. Intente nuevamente.'
        );
        return;
      }

      trackLeadConversion(data.lead_id, trackingConfig, {
        plazo_mudanza: plazoMudanza,
      });

      setConfirmedLead({
        leadId: data.lead_id,
        oficina: data.oficina || trackingConfig.oficinaId,
        estado: data.estado || 'nuevo',
        property: `${BURGOS_80_DATA.propertyName} — ${BURGOS_80_DATA.unitLabel}`,
        submittedAt: data.fecha_hora || submitTimestamp,
        nombre: cleanNombre,
        empresa: cleanEmpresa,
        cargo: cleanCargo,
        email: cleanEmail,
        telefono: cleanTelefono,
        necesidadEspacio: cleanNecesidad,
        plazoMudanza,
        profile,
        reason,
        referrer: freshAttribution.referrer,
      });
    } catch {
      setErrorMessage(
        'Error de conexión al enviar la solicitud. Intente nuevamente.'
      );
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <section
      id="contacto"
      className="border-b border-[#111210]/12 bg-[#FFFFFF] py-12 lg:py-16"
    >
      <div className="mx-auto max-w-[1440px] px-6 lg:px-12">
        <div className="mb-8 flex items-baseline justify-between border-b border-[#111210]/12 pb-3">
          <span className="font-mono text-xs text-[#565651]">
            06. Información para Brokers y Contacto Comercial
          </span>
          <span className="text-xs text-[#565651]">
            Atención directa · AD Capital
          </span>
        </div>

        <div className="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-14">
          {/* Broker Briefing Column */}
          <div className="flex flex-col justify-between lg:col-span-5">
            <div>
              <h2 className="font-display text-3xl font-medium tracking-tight text-[#111210] sm:text-4xl [text-wrap:balance]">
                Antecedentes técnicos y coordinación para brokers y empresas.
              </h2>

              <p className="mt-4 text-[17px] leading-relaxed text-[#565651]">
                Esta ficha digital reúne los antecedentes verificados de{' '}
                <strong className="font-medium text-[#111210]">
                  Burgos 80, Piso 11, Oficina 1101 (228 m²)
                </strong>{' '}
                para facilitar su evaluación preliminar y presentación ante comités ejecutivos o mandantes.
              </p>

              <div className="mt-6 divide-y divide-[#111210]/10 border-y border-[#111210]/12">
                <div className="py-3.5">
                  <p className="text-[15px] font-medium text-[#111210]">
                    Documentación técnica disponible
                  </p>
                  <p className="mt-1 text-sm leading-relaxed text-[#565651]">
                    Ficha de superficie (228 m²), detalle de programa interior habilitado, dotación de 6 estacionamientos y 1 bodega.
                  </p>
                </div>
                <div className="py-3.5">
                  <p className="text-[15px] font-medium text-[#111210]">
                    Coordinación de visitas guiadas
                  </p>
                  <p className="mt-1 text-sm leading-relaxed text-[#565651]">
                    Agendamiento directo para corredores con clientes finales, gerencias generales, finanzas o equipos de facilities.
                  </p>
                </div>
                <div className="py-3.5">
                  <p className="text-[15px] font-medium text-[#111210]">
                    Condiciones comerciales y de intermediación
                  </p>
                  <p className="mt-1 text-sm leading-relaxed text-[#565651]">
                    Los términos económicos, disponibilidad vigente y coordinación entre partes se entregan exclusivamente de forma directa por AD Capital.
                  </p>
                </div>
              </div>

              <div className="mt-8 flex flex-wrap gap-3">
                <button
                  type="button"
                  onClick={() =>
                    handleQuickReasonSelect('Consultar condiciones comerciales')
                  }
                  className="inline-flex min-h-[44px] items-center gap-2 border border-[#111210]/25 bg-[#F5F4F0] px-4 py-2 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]"
                >
                  <FileText className="h-3.5 w-3.5" aria-hidden="true" />
                  <span>Solicitar condiciones</span>
                </button>
                <button
                  type="button"
                  onClick={() => handleQuickReasonSelect('Coordinar visita')}
                  className="inline-flex min-h-[44px] items-center border border-[#111210]/25 bg-[#FFFFFF] px-4 py-2 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]"
                >
                  Agendar visita al Piso 11
                </button>
              </div>
            </div>

            <div className="mt-8 border-t border-[#111210]/12 pt-5 text-sm text-[#565651]">
              <p className="font-medium text-[#111210]">
                Inmueble en consulta
              </p>
              <p className="mt-1">
                {BURGOS_80_DATA.address} · {BURGOS_80_DATA.unitLabel} ·{' '}
                {BURGOS_80_DATA.surfaceSqm} m²
              </p>
            </div>
          </div>

          {/* Lead Capture Form Column */}
          <div id="formulario-contacto" className="lg:col-span-7">
            <div className="border border-[#111210]/15 bg-[#F5F4F0] p-6 sm:p-8">
              {confirmedLead ? (
                <div className="space-y-6" data-testid="lead-confirmation">
                  <div className="flex items-start gap-4 border-b border-[#111210]/12 pb-6">
                    <div className="flex h-10 w-10 shrink-0 items-center justify-center bg-[#1E3A2F] text-[#F5F4F0]">
                      <Check className="h-5 w-5" aria-hidden="true" />
                    </div>
                    <div>
                      <p className="font-mono text-xs text-[#8A6D46]">
                        Solicitud registrada · {confirmedLead.oficina}
                      </p>
                      <h3 className="mt-1 font-display text-2xl font-medium text-[#111210]">
                        Antecedentes enviados correctamente
                      </h3>
                      <p className="mt-2 text-sm leading-relaxed text-[#565651]">
                        Su solicitud quedó registrada con éxito. Nuestro equipo comercial tomará contacto a la brevedad para enviar la ficha y coordinar su requerimiento.
                      </p>
                    </div>
                  </div>

                  <dl className="divide-y divide-[#111210]/10 border-b border-[#111210]/12 text-xs">
                    <div className="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                      <dt className="text-[#565651]">Identificador (lead_id)</dt>
                      <dd className="font-mono text-[#111210] sm:col-span-2">
                        {confirmedLead.leadId}
                      </dd>
                    </div>
                    <div className="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                      <dt className="text-[#565651]">Inmueble consultado</dt>
                      <dd className="font-medium text-[#111210] sm:col-span-2">
                        {confirmedLead.property}
                      </dd>
                    </div>
                    <div className="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                      <dt className="text-[#565651]">Contacto y cargo</dt>
                      <dd className="text-[#111210] sm:col-span-2">
                        {confirmedLead.nombre} · {confirmedLead.cargo} en{' '}
                        {confirmedLead.empresa} ({confirmedLead.profile})
                      </dd>
                    </div>
                    <div className="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                      <dt className="text-[#565651]">Superficie / plazo</dt>
                      <dd className="text-[#111210] sm:col-span-2">
                        {confirmedLead.necesidadEspacio} · Plazo:{' '}
                        {confirmedLead.plazoMudanza}
                      </dd>
                    </div>
                    <div className="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                      <dt className="text-[#565651]">Motivo</dt>
                      <dd className="text-[#111210] sm:col-span-2">
                        {confirmedLead.reason}
                      </dd>
                    </div>
                    <div className="grid grid-cols-1 gap-1 py-3 sm:grid-cols-3">
                      <dt className="text-[#565651]">Fecha y origen</dt>
                      <dd className="font-mono text-[#111210] sm:col-span-2">
                        {confirmedLead.submittedAt} · {confirmedLead.referrer}
                      </dd>
                    </div>
                  </dl>

                  <button
                    type="button"
                    onClick={() => {
                      setConfirmedLead(null);
                      setMensaje('');
                    }}
                    className="inline-flex min-h-[44px] items-center border border-[#111210]/25 bg-[#FFFFFF] px-5 py-2.5 text-xs font-medium text-[#111210] transition-colors hover:border-[#111210]"
                  >
                    Enviar otra consulta
                  </button>
                </div>
              ) : (
                <form onSubmit={handleSubmit} noValidate className="space-y-6">
                  <div>
                    <h3 className="font-display text-2xl font-medium text-[#111210]">
                      Solicitud de información comercial
                    </h3>
                    <p className="mt-1 text-xs text-[#565651]">
                      Complete los datos para recibir ficha comercial o coordinar visita a Oficina 1101.
                    </p>
                  </div>

                  {/* Hidden Attribution & Tracking Fields (populated automatically) */}
                  <input type="hidden" name="utm_source" value={attribution.utm_source} />
                  <input type="hidden" name="utm_medium" value={attribution.utm_medium} />
                  <input type="hidden" name="utm_campaign" value={attribution.utm_campaign} />
                  <input type="hidden" name="utm_content" value={attribution.utm_content} />
                  <input type="hidden" name="utm_term" value={attribution.utm_term} />
                  <input type="hidden" name="gclid" value={attribution.gclid} />
                  <input type="hidden" name="fbclid" value={attribution.fbclid} />
                  <input type="hidden" name="li_fat_id" value={attribution.li_fat_id} />
                  <input type="hidden" name="_fbc" value={attribution.fbc} />
                  <input type="hidden" name="_fbp" value={attribution.fbp} />
                  <input type="hidden" name="oficina" value={trackingConfig.oficinaId} />
                  <input type="hidden" name="page_url" value={attribution.page_url} />
                  <input type="hidden" name="referrer" value={attribution.referrer} />
                  <input type="hidden" name="fecha_hora" value={clientTimestamp} />
                  <input type="hidden" name="lead_id" value="" />

                  {/* Honeypot field for antispam */}
                  <div className="hidden" aria-hidden="true">
                    <label htmlFor="company_fax">Fax</label>
                    <input
                      id="company_fax"
                      name="company_fax"
                      type="text"
                      tabIndex={-1}
                      autoComplete="off"
                      value={honeypot}
                      onChange={(e) => setHoneypot(e.target.value)}
                    />
                  </div>

                  {/* Profile Segmented Selector */}
                  <div>
                    <span className="block text-xs font-medium text-[#111210]">
                      Perfil del solicitante
                    </span>
                    <div className="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                      {(
                        [
                          'Broker inmobiliario',
                          'Empresa interesada',
                        ] as ProfileType[]
                      ).map((option) => {
                        const active = profile === option;
                        return (
                          <button
                            key={option}
                            type="button"
                            onClick={() => setProfile(option)}
                            aria-pressed={active}
                            className={`min-h-[44px] border px-4 py-2.5 text-left text-xs font-medium transition-colors ${
                              active
                                ? 'border-[#1E3A2F] bg-[#1E3A2F] text-[#F5F4F0]'
                                : 'border-[#111210]/20 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50'
                            }`}
                          >
                            {option}
                          </button>
                        );
                      })}
                    </div>
                  </div>

                  {/* Reason Selector */}
                  <div>
                    <span className="block text-xs font-medium text-[#111210]">
                      Motivo de la consulta
                    </span>
                    <div className="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
                      {(
                        [
                          'Solicitar información',
                          'Consultar condiciones comerciales',
                          'Coordinar visita',
                        ] as InquiryReason[]
                      ).map((option) => {
                        const active = reason === option;
                        return (
                          <button
                            key={option}
                            type="button"
                            onClick={() => setReason(option)}
                            aria-pressed={active}
                            className={`min-h-[44px] border px-3 py-2 text-left text-xs font-medium transition-colors ${
                              active
                                ? 'border-[#111210] bg-[#111210] text-[#F5F4F0]'
                                : 'border-[#111210]/20 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50'
                            }`}
                          >
                            {option}
                          </button>
                        );
                      })}
                    </div>
                  </div>

                  <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                      <label
                        htmlFor="fullName"
                        className="block text-xs font-medium text-[#111210]"
                      >
                        Nombre y apellido
                      </label>
                      <input
                        id="fullName"
                        name="nombre"
                        type="text"
                        required
                        autoComplete="name"
                        placeholder="Ej. Carolina Valdivia"
                        value={nombre}
                        onChange={(e) => setNombre(e.target.value)}
                        className="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                      />
                    </div>

                    <div>
                      <label
                        htmlFor="email"
                        className="block text-xs font-medium text-[#111210]"
                      >
                        Email corporativo
                      </label>
                      <input
                        id="email"
                        name="email"
                        type="email"
                        required
                        autoComplete="email"
                        placeholder="nombre@empresa.cl"
                        value={email}
                        onChange={(e) => setEmail(e.target.value)}
                        className="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                      />
                    </div>

                    <div>
                      <label
                        htmlFor="phone"
                        className="block text-xs font-medium text-[#111210]"
                      >
                        Teléfono / WhatsApp
                      </label>
                      <input
                        id="phone"
                        name="telefono"
                        type="tel"
                        required
                        autoComplete="tel"
                        placeholder="+56 9 0000 0000"
                        value={telefono}
                        onChange={(e) => setTelefono(e.target.value)}
                        className="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                      />
                    </div>

                    <div>
                      <label
                        htmlFor="organization"
                        className="block text-xs font-medium text-[#111210]"
                      >
                        Empresa o corredora
                      </label>
                      <input
                        id="organization"
                        name="empresa"
                        type="text"
                        required
                        autoComplete="organization"
                        placeholder="Ej. Consultora / Empresa"
                        value={empresa}
                        onChange={(e) => setEmpresa(e.target.value)}
                        className="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                      />
                    </div>

                    <div>
                      <label
                        htmlFor="jobTitle"
                        className="block text-xs font-medium text-[#111210]"
                      >
                        Cargo
                      </label>
                      <input
                        id="jobTitle"
                        name="cargo"
                        type="text"
                        required
                        autoComplete="organization-title"
                        placeholder="Ej. Gerente de Administración / Broker"
                        value={cargo}
                        onChange={(e) => setCargo(e.target.value)}
                        className="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                      />
                    </div>

                    <div>
                      <label
                        htmlFor="spaceNeed"
                        className="block text-xs font-medium text-[#111210]"
                      >
                        m² o N° de personas que necesitan
                      </label>
                      <input
                        id="spaceNeed"
                        name="necesidad_espacio"
                        type="text"
                        required
                        placeholder="Ej. 220 m² o 18 personas"
                        value={necesidadEspacio}
                        onChange={(e) => setNecesidadEspacio(e.target.value)}
                        className="mt-1.5 min-h-[44px] w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                      />
                    </div>
                  </div>

                  {/* Move Timeline Selector */}
                  <div>
                    <span className="block text-xs font-medium text-[#111210]">
                      Plazo de mudanza
                    </span>
                    <div className="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
                      {(
                        [
                          'Menos de 3 meses',
                          '3-6 meses',
                          'Más de 6 meses',
                        ] as MoveTimeline[]
                      ).map((option) => {
                        const active = plazoMudanza === option;
                        return (
                          <button
                            key={option}
                            type="button"
                            onClick={() => setPlazoMudanza(option)}
                            aria-pressed={active}
                            className={`min-h-[44px] border px-3 py-2 text-left text-xs font-medium transition-colors ${
                              active
                                ? 'border-[#1E3A2F] bg-[#1E3A2F] text-[#F5F4F0]'
                                : 'border-[#111210]/20 bg-[#FFFFFF] text-[#111210] hover:border-[#111210]/50'
                            }`}
                          >
                            {option}
                          </button>
                        );
                      })}
                    </div>
                  </div>

                  <div>
                    <label
                      htmlFor="message"
                      className="block text-xs font-medium text-[#111210]"
                    >
                      Mensaje opcional
                    </label>
                    <textarea
                      id="message"
                      name="mensaje"
                      rows={3}
                      placeholder="Indique disponibilidad horaria sugerida o requerimientos técnicos específicos de su cliente."
                      value={mensaje}
                      onChange={(e) => setMensaje(e.target.value)}
                      className="mt-1.5 w-full border border-[#111210]/20 bg-[#FFFFFF] px-3.5 py-2.5 text-sm text-[#111210] placeholder:text-[#565651]/60 focus:border-[#1E3A2F] focus:outline-none"
                    />
                  </div>

                  <div className="flex items-start gap-3">
                    <input
                      id="consent"
                      name="consentimiento"
                      type="checkbox"
                      required
                      checked={consentimiento}
                      onChange={(e) => setConsentimiento(e.target.checked)}
                      className="mt-1 h-4 w-4 accent-[#1E3A2F]"
                    />
                    <label
                      htmlFor="consent"
                      className="text-sm leading-relaxed text-[#565651]"
                    >
                      Autorizo el tratamiento de mis datos de contacto por parte de AD Capital exclusivamente para gestionar esta consulta comercial sobre Burgos 80.
                    </label>
                  </div>

                  {errorMessage && (
                    <div
                      role="alert"
                      className="border border-[#9A3412]/40 bg-[#9A3412]/8 px-4 py-3 text-xs font-medium text-[#9A3412]"
                    >
                      {errorMessage}
                    </div>
                  )}

                  <div className="flex flex-wrap items-center justify-between gap-4 border-t border-[#111210]/12 pt-5">
                    <span className="font-mono text-[11px] text-[#565651]">
                      Burgos 80 · Piso 11, Oficina 1101
                    </span>
                    <button
                      type="submit"
                      disabled={isSubmitting}
                      className="inline-flex min-h-[44px] items-center justify-center bg-[#111210] px-6 py-3 text-xs font-medium text-[#F5F4F0] transition-colors duration-150 hover:bg-[#1E3A2F] disabled:opacity-60 whitespace-nowrap shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#1E3A2F]"
                    >
                      {isSubmitting ? 'Enviando solicitud...' : 'Enviar solicitud comercial'}
                    </button>
                  </div>
                </form>
              )}
            </div>
          </div>
        </div>
      </div>
    </section>
  );
}
