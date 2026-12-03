export interface GalleryItem {
  id: string;
  index: string;
  title: string;
  program: string;
  description: string;
  image: string;
  alt: string;
}

export interface BlueprintShape {
  kind: 'rect' | 'polygon';
  x?: number;
  y?: number;
  width?: number;
  height?: number;
  points?: string;
}

export interface FloorZone {
  id: string;
  code: string;
  name: string;
  category: string;
  description: string;
  shapes: BlueprintShape[];
  labelPoint: { x: number; y: number };
}

export interface ConnectivityQuery {
  id: string;
  label: string;
  category: string;
  textQuery: string;
  contextNote: string;
}

export const BURGOS_80_DATA = {
  brand: 'AD Capital',
  propertyName: 'Burgos 80',
  unitLabel: 'Piso 11 · Oficina 1101',
  address: 'Calle Burgos 80, Las Condes, Santiago',
  operationType: 'Arriendo Corporativo',
  surfaceSqm: 228,
  floorNumber: 11,
  unitNumber: '1101',
  parkingSpaces: 6,
  storageUnits: 1,
  fitoutHeadline:
    'Oficina corporativa habilitada con terminaciones de primer nivel en el eje Apoquindo.',
  fitoutNarrative:
    'Emplazada en el piso 11 de Calle Burgos 80, la Oficina 1101 ofrece una planta de 228 m² lista para operar, diseñada para firmas que requieren una distribución equilibrada entre áreas representativas de recepción, salas de directorio, privados ejecutivos y zona operativa abierta.',
  secondaryNarrative:
    'Su habilitación interior contempla terminaciones de estándar corporativo, iluminación arquitectónica, divisiones vidriadas y recintos de apoyo completos, complementados por 6 estacionamientos y 1 bodega en un entorno de alta conectividad peatonal y vehicular.',
  video: {
    mp4: '/media/burgos80-provisional.mp4',
    webm: '/media/burgos80-provisional.webm',
    poster: '/src/assets/images/burgos80_workstations_1796333990415.jpg',
    statusNote: 'Material audiovisual provisional · Reemplazable desde el administrador',
  },
  blueprintImage: '/assets/aistudio/oficina_1101_4K_66f195eb.png',
  confirmedSpecs: [
    { label: 'Dirección', value: 'Calle Burgos 80, Las Condes, Santiago' },
    { label: 'Ubicación en edificio', value: 'Piso 11 · Oficina 1101' },
    { label: 'Superficie útil', value: '228 m²' },
    { label: 'Estacionamientos', value: '6 unidades' },
    { label: 'Bodegas', value: '1 unidad' },
    { label: 'Estado de entrega', value: 'Oficina habilitada · Terminaciones de primer nivel' },
  ],
  programItems: [
    'Recepción y sala de espera',
    'Oficinas privadas',
    'Dos salas de reuniones',
    'Estaciones de trabajo',
    'Servicios higiénicos',
    'Cafetería',
  ],
  commercialDisclosure: [
    { label: 'Canon de arriendo', value: 'Disponible bajo consulta comercial directa' },
    { label: 'Gastos comunes', value: 'Antecedente por confirmar según liquidación vigente' },
    { label: 'Disponibilidad y plazos', value: 'A confirmar con equipo comercial AD Capital' },
    { label: 'Mobiliario y condiciones específicas', value: 'Validación presencial o vía ficha comercial' },
  ],
  gallery: [
    {
      id: 'workstations',
      index: '01',
      title: 'Estaciones de trabajo y privados',
      program: 'Área operativa · Piso 11',
      description:
        'Planta de trabajo con luz natural perimetral, cielo acústico e integración directa hacia oficinas privadas vidriadas.',
      image: '/src/assets/images/burgos80_workstations_1796333990415.jpg',
      alt: 'Estaciones de trabajo y oficinas privadas vidriadas en Oficina 1101 de Burgos 80',
    },
    {
      id: 'meeting',
      index: '02',
      title: 'Salas de reuniones',
      program: 'Dos recintos independientes',
      description:
        'Dos salas de reuniones habilitadas con tratamiento acústico, cierre vidriado y conectividad para sesiones de directorio.',
      image: '/src/assets/images/burgos80_meeting_room_1796333990351.jpg',
      alt: 'Sala de reuniones corporativa con revestimiento acústico y mesa de directorio',
    },
    {
      id: 'cafeteria',
      index: '03',
      title: 'Cafetería y servicios',
      program: 'Área de apoyo interno',
      description:
        'Recinto de cafetería equipado para el equipo interno junto a batería de servicios higiénicos integrados en planta.',
      image: '/src/assets/images/burgos80_cafeteria_1796333990667.jpg',
      alt: 'Cafetería interior y zona de descanso en oficina corporativa',
    },
  ] as GalleryItem[],
  // Coordinates aligned to /assets/aistudio/oficina_1101_4K_66f195eb.png (4096x1384 => viewBox 0 0 1000 338)
  floorPlanZones: [
    {
      id: 'recepcion',
      code: 'Z-01',
      name: 'Recepción',
      category: 'Acceso Principal',
      description:
        'Hall de recepción principal frente a núcleo de ascensores, con mesón curvo de atención y distribución hacia ala poniente y ala oriente.',
      shapes: [{ kind: 'rect', x: 318, y: 36, width: 256, height: 84 }],
      labelPoint: { x: 446, y: 78 },
    },
    {
      id: 'espera',
      code: 'Z-02',
      name: 'Sala de Espera',
      category: 'Atención a Visitas',
      description:
        'Estar de espera contiguo a recepción con acceso reservado antes de ingresar a privados o directorio.',
      shapes: [{ kind: 'rect', x: 222, y: 36, width: 94, height: 88 }],
      labelPoint: { x: 269, y: 80 },
    },
    {
      id: 'privado-01',
      code: 'Z-03',
      name: 'Privado 01',
      category: 'Dirección y Gerencia',
      description:
        'Oficina privada principal en sector norponiente con módulo de apoyo adjunto e iluminación natural perimetral.',
      shapes: [{ kind: 'rect', x: 28, y: 36, width: 192, height: 106 }],
      labelPoint: { x: 124, y: 89 },
    },
    {
      id: 'reunion-01',
      code: 'Z-04',
      name: 'Sala de Reuniones 01',
      category: 'Directorio Poniente',
      description:
        'Sala de reuniones de gran formato en esquina surponiente con mesa para 10 personas y acceso directo desde hall.',
      shapes: [{ kind: 'rect', x: 28, y: 146, width: 158, height: 154 }],
      labelPoint: { x: 107, y: 223 },
    },
    {
      id: 'privado-02',
      code: 'Z-05',
      name: 'Privado 02',
      category: 'Oficina Ejecutiva',
      description:
        'Segunda oficina privada en ala surponiente equipada con puesto ejecutivo y estar de reuniones informales.',
      shapes: [{ kind: 'rect', x: 189, y: 204, width: 133, height: 96 }],
      labelPoint: { x: 255, y: 252 },
    },
    {
      id: 'area-trabajo',
      code: 'Z-06',
      name: 'Área de Trabajo',
      category: 'Planta Operativa',
      description:
        'Zona operativa abierta en ala oriente con estaciones de trabajo modulares y frente continuo hacia ventanal perimetral.',
      shapes: [
        {
          kind: 'polygon',
          points: '714,36 962,36 962,300 846,300 846,180 714,180',
        },
      ],
      labelPoint: { x: 838, y: 108 },
    },
    {
      id: 'reunion-02',
      code: 'Z-07',
      name: 'Sala de Reuniones 02',
      category: 'Directorio Oriente',
      description:
        'Segunda sala de reuniones independiente integrada en el ala oriente, con mesa para 12 personas y cierre vidriado.',
      shapes: [{ kind: 'rect', x: 672, y: 184, width: 171, height: 116 }],
      labelPoint: { x: 757, y: 242 },
    },
    {
      id: 'cafeteria',
      code: 'Z-08',
      name: 'Cafetería',
      category: 'Apoyo y Bienestar',
      description:
        'Recinto de cafetería con mesón y lavaplatos integrado en el sector central-oriente junto al área operativa.',
      shapes: [{ kind: 'rect', x: 576, y: 194, width: 94, height: 106 }],
      labelPoint: { x: 623, y: 247 },
    },
    {
      id: 'servicios',
      code: 'Z-09',
      name: 'Servicios Higiénicos',
      category: 'Núcleo Sanitario',
      description:
        'Dos baterías de servicios higiénicos ubicadas a ambos costados del núcleo central de ascensores y circulaciones.',
      shapes: [
        { kind: 'rect', x: 266, y: 126, width: 56, height: 74 },
        { kind: 'rect', x: 576, y: 122, width: 90, height: 68 },
      ],
      labelPoint: { x: 621, y: 156 },
    },
  ] as FloorZone[],
  connectivityQueries: [
    {
      id: 'burgos80',
      label: 'Burgos 80 (Oficina 1101)',
      category: 'Inmueble',
      textQuery: 'Burgos 80, Las Condes, Santiago, Chile',
      contextNote: 'Emplazamiento del inmueble corporativo',
    },
    {
      id: 'apoquindo',
      label: 'Avenida Apoquindo',
      category: 'Eje Vial Principal',
      textQuery: 'Avenida Apoquindo con Burgos, Las Condes, Santiago, Chile',
      contextNote: 'Acceso inmediato al corredor financiero y comercial',
    },
    {
      id: 'alcantara',
      label: 'Metro Alcántara (L1)',
      category: 'Transporte Subterráneo',
      textQuery: 'Metro Alcántara, Las Condes, Santiago, Chile',
      contextNote: 'Estación Línea 1 hacia el poniente',
    },
    {
      id: 'escuela-militar',
      label: 'Metro Escuela Militar (L1)',
      category: 'Transporte Subterráneo',
      textQuery: 'Metro Escuela Militar, Las Condes, Santiago, Chile',
      contextNote: 'Nodo intermodal Línea 1 hacia el oriente',
    },
  ] as ConnectivityQuery[],
};
