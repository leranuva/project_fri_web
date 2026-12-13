import MiniSearch from 'minisearch';

export const base = '/admin/tariff-catalog/book/';
export const pdf = '/admin/tariff-catalog/document';
export const normalize = (value: string) => value.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();

export interface Note {
  titulo: string;
  texto: string;
  pagina: number;
  pagina_fin: number;
}
export interface Section {
  id: string;
  titulo: string;
  capitulos: string[];
  notas: Note[];
}
export interface Chapter {
  id: string;
  titulo: string;
  seccion_id: string | null;
  notas: Note[];
  pagina: number;
}
export interface Entry {
  codigo: string;
  codigo_limpio: string;
  seccion_id: string | null;
  seccion_titulo: string;
  capitulo_id: string;
  capitulo_titulo: string;
  partida_codigo: string;
  partida_titulo: string;
  ruta_jerarquica: string[];
  designacion_final: string;
  unidad_fisica: string;
  arancel_raw: string;
  arancel_porcentaje: number | null;
  arancel_especifico: { importe: number; unidad: string } | null;
  es_arancel_mixto: boolean;
  observaciones: string;
  pagina_pdf: number;
  pagina_pdf_fin: number;
  nivel: number;
  orden: number;
}
export type Group = Pick<Entry, 'capitulo_id' | 'designacion_final' | 'pagina_pdf' | 'nivel' | 'orden'>;
export interface Tariffs { subpartidas: Entry[]; renglones: Entry[]; grupos: Group[] }
export interface Notes { secciones: Section[]; capitulos: Chapter[]; introduccion: (Note & { id: string })[] }

export function buildIndex(entries: Entry[]) {
  const index = new MiniSearch<Entry>({
    idField: 'codigo_limpio',
    fields: ['codigo', 'codigo_limpio', 'designacion_final', 'ruta_jerarquica', 'partida_titulo', 'capitulo_titulo'],
    extractField: (entry, field) => {
      const value = entry[field as keyof Entry];
      return Array.isArray(value) ? value.join(' ') : String(value ?? '');
    },
    processTerm: normalize,
  });
  index.addAll(entries);
  return index;
}

export function search(query: string, entries: Entry[], byCode: Map<string, Entry>, index: MiniSearch<Entry>) {
  const term = query.trim();
  if (!term) return entries;
  if (/^\d[\d.\s]*$/.test(term)) {
    const code = term.replace(/\D/g, '');
    return entries.filter(entry => entry.codigo_limpio.startsWith(code));
  }
  return index.search(term, {
    prefix: true,
    fuzzy: (word) => word.length >= 5 ? 0.2 : false,
    combineWith: 'AND',
    boost: { designacion_final: 5, ruta_jerarquica: 2 },
  }).flatMap(({ id }) => {
    const entry = byCode.get(String(id));
    return entry ? [entry] : [];
  });
}

export function tax(cif: number, rate: number, specific: number, ice: number) {
  const cents = (amount: number) => Math.round((amount + 1e-9) * 100);
  const customs = cents(cif);
  const ad = cents(cif * rate / 100 + specific);
  const fodinfa = cents(cif * 0.005);
  const excise = cents(ice);
  const iva = Math.round((customs + ad + fodinfa + excise) * 15 / 100);
  const total = ad + fodinfa + excise + iva;
  return { ad: ad / 100, fodinfa: fodinfa / 100, iva: iva / 100, total: total / 100, landed: (customs + total) / 100 };
}
