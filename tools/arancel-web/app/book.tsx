'use client';

import { useDeferredValue, useEffect, useMemo, useRef, useState } from 'react';
import { base, buildIndex, pdf, search, tax, type Chapter, type Entry, type Group, type Note, type Notes, type Tariffs } from './catalog';

const money = new Intl.NumberFormat('es-EC', { style: 'currency', currency: 'USD' });
const count = new Intl.NumberFormat('es-EC');
const size = 40;

function source(page: number) {
  return <a href={pdf + '#page=' + page} target="_blank" rel="noreferrer">PDF · p. {page}</a>;
}

function LegalText({ notes }: { notes: Note[] }) {
  return notes.length ? notes.map((note, i) => <section className="legal-block" key={i}>
    <header><h3>{note.titulo}</h3>{source(note.pagina)}</header>
    <p className="transcript">{note.texto}</p>
  </section>) : <p>El documento no presenta notas en este apartado.</p>;
}

function Calculator({ entry }: { entry: Entry }) {
  const [values, setValues] = useState({ fob: '', shipping: '', insurance: '', ice: '', quantity: '' });
  const cif = Number(values.fob) + Number(values.shipping) + Number(values.insurance);
  const specific = entry.arancel_especifico;
  const interpretable = entry.arancel_porcentaje !== null || specific !== null;
  const valid = Object.values(values).every(value => Number.isFinite(Number(value)) && Number(value) >= 0);
  const result = values.fob !== '' && valid && interpretable && (!specific || Number(values.quantity) > 0)
    ? tax(cif, entry.arancel_porcentaje ?? 0, specific ? specific.importe * Number(values.quantity) : 0, Number(values.ice))
    : null;
  const input = (name: keyof typeof values, label: string) => <label>{label}
    <input type="number" min="0" step="any" value={values[name]} onChange={event => setValues({ ...values, [name]: event.target.value })} />
  </label>;

  return <div className="calculator">
    <p className="muted">Estimación en USD con el arancel de referencia de 2023. Verifica la tarifa y el ICE vigentes antes de declarar.</p>
    {!interpretable ? <p role="status">Esta tarifa requiere revisión manual. Consulta el arancel aplicado y las notas del PDF.</p> : <>
      {specific && <p role="status">La tarifa incluye {money.format(specific.importe)} por {specific.unidad}. Ingresa la cantidad correspondiente.</p>}
      <div className="form-grid">
        {input('fob', 'Valor FOB (USD)')}{input('shipping', 'Flete (USD)')}
        {input('insurance', 'Seguro (USD)')}{input('ice', 'ICE (USD, si aplica)')}
        {specific && input('quantity', 'Cantidad en ' + specific.unidad)}
      </div>
      <dl className="amounts" aria-live="polite">
        <div><dt>Valor CIF</dt><dd>{money.format(cif)}</dd></div>
        <div><dt>Arancel</dt><dd>{result ? money.format(result.ad) : '—'}</dd></div>
        <div><dt>FODINFA · 0,5 %</dt><dd>{result ? money.format(result.fodinfa) : '—'}</dd></div>
        <div><dt>IVA · 15 %</dt><dd>{result ? money.format(result.iva) : '—'}</dd></div>
        <div><dt>Total tributos</dt><dd>{result ? money.format(result.total) : '—'}</dd></div>
        <div><dt>Costo nacionalizado</dt><dd>{result ? money.format(result.landed) : '—'}</dd></div>
      </dl>
    </>}
  </div>;
}

function rateLabel(entry: Entry) {
  return entry.arancel_porcentaje !== null && !entry.es_arancel_mixto
    ? entry.arancel_porcentaje + ' %'
    : entry.arancel_raw;
}

export default function Book() {
  const [tariffs, setTariffs] = useState<Tariffs>();
  const [notes, setNotes] = useState<Notes>();
  const [error, setError] = useState(false);
  const [dark, setDark] = useState(false);
  const [saved, setSaved] = useState(false);
  const [query, setQuery] = useState('');
  const deferred = useDeferredValue(query);
  const [section, setSection] = useState('');
  const [chapter, setChapter] = useState('');
  const [rate, setRate] = useState('');
  const [observed, setObserved] = useState(false);
  const [limit, setLimit] = useState(size);
  const [mode, setMode] = useState<'results' | 'chapter' | 'reference'>('results');
  const [reference, setReference] = useState('');
  const [selected, setSelected] = useState('');
  const [copied, setCopied] = useState('');
  const [legalChapter, setLegalChapter] = useState<Chapter>();
  const legal = useRef<HTMLDialogElement>(null);

  useEffect(() => {
    setDark(localStorage.getItem('arancel-theme') === 'dark');
    const controller = new AbortController();
    const read = async (name: string) => {
      const response = await fetch(base + 'data/' + name + '.json', { signal: controller.signal });
      if (!response.ok) throw new Error(name);
      return response.json();
    };
    Promise.all([read('arancel_partidas'), read('arancel_notas')])
      .then(([rows, references]) => { setTariffs(rows); setNotes(references); })
      .catch(() => { if (!controller.signal.aborted) setError(true); });
    return () => controller.abort();
  }, []);

  useEffect(() => {
    if (!tariffs || !('serviceWorker' in navigator)) return;
    let active = true;
    navigator.serviceWorker.register(base + 'sw.js', { scope: base })
      .then(() => navigator.serviceWorker.ready)
      .then(registration => {
        if (active && registration.scope.endsWith(base)) setSaved(true);
      }).catch(() => {});
    return () => { active = false; };
  }, [tariffs]);

  const lookup = useMemo(() => {
    if (!tariffs) return undefined;
    const entries = [...tariffs.subpartidas].sort((a, b) => a.codigo_limpio.localeCompare(b.codigo_limpio));
    return { entries, byCode: new Map(entries.map(row => [row.codigo_limpio, row])), index: buildIndex(entries) };
  }, [tariffs]);

  const current = notes?.capitulos.find(item => item.id === chapter);
  const activeReference = notes?.introduccion.find(item => item.id === reference);
  const results = useMemo(() => {
    if (!lookup || mode !== 'results') return [];
    return search(deferred, lookup.entries, lookup.byCode, lookup.index).filter(entry => {
      if (section && (entry.seccion_id ?? '98') !== section) return false;
      if (chapter && entry.capitulo_id !== chapter) return false;
      if (observed && !entry.observaciones) return false;
      const percent = entry.arancel_porcentaje;
      if (rate === 'mixed') return entry.es_arancel_mixto;
      if (rate && (percent === null || entry.es_arancel_mixto)) return false;
      if (rate === '0') return percent === 0;
      if (rate === 'middle') return percent! >= 5 && percent! <= 15;
      if (rate === 'high') return percent! > 20;
      return true;
    });
  }, [mode, lookup, deferred, section, chapter, rate, observed]);

  const chapterRows = useMemo<(Entry | Group)[]>(() => {
    if (!tariffs || mode !== 'chapter') return [];
    return [...tariffs.subpartidas, ...tariffs.renglones, ...tariffs.grupos]
      .filter(row => row.capitulo_id === chapter)
      .sort((a, b) => a.pagina_pdf - b.pagina_pdf || a.orden - b.orden);
  }, [chapter, mode, tariffs]);

  useEffect(() => {
    if (mode === 'chapter' && selected) {
      document.getElementById('row-' + selected)?.scrollIntoView({ block: 'center' });
    }
  }, [mode, selected]);

  function openChapter(id: string, code = '') {
    setChapter(id);
    setSection(notes?.capitulos.find(item => item.id === id)?.seccion_id ?? '98');
    setSelected(code);
    setMode('chapter');
    if (!code) document.getElementById('content')?.scrollTo({ top: 0 });
  }

  function filter() {
    setMode('results');
    setLimit(size);
  }

  function showNotes(id: string) {
    setLegalChapter(notes?.capitulos.find(item => item.id === id));
    legal.current?.showModal();
  }

  async function copy(code: string) {
    try {
      await navigator.clipboard.writeText(code);
      setCopied(code);
    } catch {
      setCopied('error');
    }
  }

  return <div className="book" data-theme={dark ? 'dark' : 'light'}>
    <header className="masthead">
      <div><p className="edition">RESOLUCIÓN COMEX 002-2023</p><h1>Arancel del Ecuador</h1></div>
      <nav aria-label="Herramientas del libro">
        {saved && <span className="offline">Disponible sin conexión</span>}
        <a href={pdf} target="_blank" rel="noreferrer">PDF original ↗</a>
        <button type="button" aria-pressed={dark} onClick={() => {
          localStorage.setItem('arancel-theme', dark ? 'light' : 'dark');
          setDark(!dark);
        }}>{dark ? 'Modo claro' : 'Modo oscuro'}</button>
      </nav>
    </header>

    <div className="panels">
      <aside className="book-index" aria-label="Índice del arancel">
        <details className="mobile-index" open>
          <summary>Índice</summary>
          <button className="tree-button" onClick={() => { setChapter(''); setSection(''); filter(); }}>Buscar en todo el arancel</button>
          {notes?.introduccion.map(item => <button key={item.id} className="tree-button" aria-pressed={mode === 'reference' && reference === item.id}
            onClick={() => { setReference(item.id); setMode('reference'); }}>{item.titulo}</button>)}
          <h2>Secciones y capítulos</h2>
          {notes?.secciones.map(item => <details className="tree-section" key={item.id}>
            <summary><span className="mono">{item.id}</span> {item.titulo}</summary>
            {item.capitulos.map(id => <button className="tree-button" aria-pressed={mode === 'chapter' && chapter === id} key={id} onClick={() => openChapter(id)}>
              <span className="mono">{id}</span> {notes.capitulos.find(item => item.id === id)?.titulo}
            </button>)}
          </details>)}
          {notes && <button className="tree-button" aria-pressed={mode === 'chapter' && chapter === '98'} onClick={() => openChapter('98')}>98 Mercancías con tratamiento especial</button>}
        </details>
      </aside>

      <main className="reading" id="content">
        <div className="searchbar">
          <label htmlFor="arancel-query">Buscar mercancía o código</label>
          <input id="arancel-query" type="search" value={query} placeholder="Ej. herramientas, atún o 0302.99"
            onChange={event => { if (mode !== 'results') { setChapter(''); setSection(''); } setQuery(event.target.value); filter(); }} />
          <div className="filters">
            <label>Sección<select value={section} onChange={event => { setSection(event.target.value); setChapter(''); filter(); }}>
              <option value="">Todas</option>
              {notes?.secciones.map(item => <option value={item.id} key={item.id}>{item.id} · {item.titulo}</option>)}
              <option value="98">Capítulo especial</option>
            </select></label>
            <label>Capítulo<select value={chapter} onChange={event => { setChapter(event.target.value); filter(); }}>
              <option value="">Todos</option>
              {notes?.capitulos.filter(item => !section || (item.seccion_id ?? '98') === section).map(item =>
                <option value={item.id} key={item.id}>{item.id} · {item.titulo}</option>)}
            </select></label>
            <label>Arancel<select value={rate} onChange={event => { setRate(event.target.value); filter(); }}>
              <option value="">Todos</option><option value="0">0 %</option><option value="middle">5 % a 15 %</option>
              <option value="high">Más de 20 %</option><option value="mixed">Mixtos</option>
            </select></label>
            <label className="check"><input type="checkbox" checked={observed} onChange={event => { setObserved(event.target.checked); filter(); }} /> Con observaciones</label>
          </div>
        </div>

        {error && <p role="alert">No se pudo cargar el libro. <button onClick={() => location.reload()}>Reintentar</button></p>}
        {!lookup && !error && <p role="status">Preparando el índice arancelario…</p>}

        {mode === 'results' && lookup && <>
          <div className="view-header"><h2>Subpartidas nacionales</h2><p aria-live="polite">{count.format(results.length)} resultados</p></div>
          {!results.length && <p>Prueba con otro término o ajusta los filtros.</p>}
          <div className="cards">
            {results.slice(0, limit).map(entry => <article className="entry" key={entry.codigo_limpio}>
              <div className="entry-top"><div>
                <span className="code">{entry.codigo}</span>
                <button className="copy" type="button" onClick={() => copy(entry.codigo)} aria-label={'Copiar código ' + entry.codigo}>
                  {copied === entry.codigo ? 'Copiado' : 'Copiar'}
                </button>
              </div><span className="rate">{rateLabel(entry)}</span></div>
              <h3>{entry.designacion_final}</h3>
              <p className="breadcrumb">{[entry.seccion_titulo, 'Cap. ' + entry.capitulo_id + ' · ' + entry.capitulo_titulo,
                entry.partida_codigo + ' · ' + entry.partida_titulo, ...entry.ruta_jerarquica.slice(0, -1)].join(' › ')}</p>
              <div className="row-meta"><span>U.F. <strong>{entry.unidad_fisica}</strong></span>{source(entry.pagina_pdf)}</div>
              {entry.observaciones && <p className="observation"><strong>Observaciones</strong> {entry.observaciones}</p>}
              <div className="entry-actions">
                <button type="button" onClick={() => openChapter(entry.capitulo_id, entry.codigo_limpio)}>Ver en el capítulo</button>
                <button type="button" onClick={() => showNotes(entry.capitulo_id)}>Ver notas legales del capítulo</button>
              </div>
              <details className="tax-details"><summary>Calculadora de tributos</summary><Calculator entry={entry} /></details>
            </article>)}
          </div>
          {copied === 'error' && <p role="status">Selecciona el código para copiarlo manualmente.</p>}
          {results.length > limit && <button className="more" onClick={() => setLimit(limit + size)}>Mostrar más subpartidas</button>}
        </>}

        {mode === 'chapter' && current && <>
          <div className="view-header"><div><p className="edition">CAPÍTULO {current.id}</p><h2>{current.titulo}</h2></div>{source(current.pagina)}</div>
          <div className="chapter-actions">
            <button onClick={filter}>Buscar en el capítulo</button>
            <button onClick={() => showNotes(current.id)}>Ver notas legales del capítulo</button>
          </div>
          <div className="table-wrap">
            <table><thead><tr><th>Código</th><th>Designación de la mercancía</th><th>U.F.</th><th>Arancel</th><th>Observaciones</th></tr></thead>
              <tbody>{chapterRows.map(row => {
                const code = 'codigo' in row ? row : undefined;
                const highlighted = !!code && selected === code.codigo_limpio;
                return <tr key={code?.codigo_limpio ?? row.pagina_pdf + ':' + row.orden} id={code ? 'row-' + code.codigo_limpio : undefined} className={highlighted ? 'highlight' : undefined}>
                  <td className="mono">{code?.codigo}</td>
                  <td style={{ paddingInlineStart: 12 + 9 * row.nivel }}>{row.designacion_final}</td>
                  <td>{code?.unidad_fisica}</td><td className="mono">{code?.arancel_raw}</td><td>{code?.observaciones}</td>
                </tr>;
              })}</tbody></table>
          </div>
        </>}

        {mode === 'reference' && activeReference && <>
          <div className="view-header"><h2>{activeReference.titulo}</h2>{source(activeReference.pagina)}</div>
          <p className="transcript reference">{activeReference.texto}</p>
        </>}
      </main>
    </div>

    <dialog ref={legal} className="notes-dialog">
      <div className="dialog-head"><div><p className="edition">NOTAS LEGALES</p><h2>Capítulo {legalChapter?.id} · {legalChapter?.titulo}</h2></div>
        <button autoFocus type="button" onClick={() => legal.current?.close()}>Cerrar</button>
      </div>
      {legalChapter && <>
        <LegalText notes={legalChapter.notas} />
        {legalChapter.seccion_id && <details className="section-notes"><summary>Notas de la sección {legalChapter.seccion_id}</summary>
          <LegalText notes={notes?.secciones.find(item => item.id === legalChapter.seccion_id)?.notas ?? []} />
        </details>}
      </>}
    </dialog>
  </div>;
}
