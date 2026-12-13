"""Extract the digitized Ecuador COMEX 002-2023 tariff and its legal notes."""
import argparse
from collections import Counter
import json
from pathlib import Path
import re

import pymupdf

CODE = re.compile(r"(?:\d{2}\.\d{2}|\d{4}(?:\.\d{2}){1,3})")
SECTION = re.compile(r"Secci[oó]n ([IVXLCDM]+)", re.I)
CHAPTER = re.compile(r"Cap[ií]tulo\s+(\d{1,2})", re.I)
NOTE = re.compile(r"Notas?(?: (?:legal(?:es)?|NANDINA|de (?:subpartida[s]?|cap[ií]tulo|secci[oó]n)|complementarias?(?: nacionales?)?|nacionales?))*[.:]?", re.I)
DASHES = re.compile(r"^((?:[-–—•]\s*)+)")
NUMBER = r"\d+(?:[.,]\d+)?"
SPECIFIC = re.compile(
    rf"(?:(?P<rate>{NUMBER})\s*%?\s*\+\s*)?(?:USD|US\$)\s*(?P<amount>{NUMBER})\s*"
    r"(?P<unit>G\.A\.L\.\s*\([^)]+\)|c/\s*(?:2)?u|(?:/|por\s+)(?:kg(?:\s+neto)?|par|litros?|l|u(?:nidades?)?)\.?)",
    re.I,
)

def clean(text):
    return ' '.join(text.split())


def table_of_contents(doc):
    sections, chapters = {}, {}
    chapter = None
    section = None
    for page in doc[4:9]:
        for line in map(str.strip, page.get_text().splitlines()):
            if not line or line.isdecimal() and len(line) > 2:
                continue
            if SECTION.fullmatch(line):
                section = SECTION.fullmatch(line)[1]
                sections[section] = {'id': section, 'titulo': '', 'capitulos': [], 'notas': []}
                chapter = None
            elif section and re.fullmatch(r'\d{1,2}(?:\s+.+)?', line):
                chapter = line.split()[0].zfill(2)
                chapters[chapter] = {'id': chapter, 'titulo': line.partition(' ')[2].strip(), 'seccion_id': section, 'notas': []}
                sections[section]['capitulos'].append(chapter)
            elif section and not chapter and not re.match(r'(?:Cap\.|Notas? de )', line, re.I):
                sections[section]['titulo'] = clean(sections[section]['titulo'] + ' ' + line)
            elif chapter and not re.match(r'(?:Cap\.|Notas? de )', line, re.I):
                chapters[chapter]['titulo'] = clean(chapters[chapter]['titulo'] + ' ' + line)
    chapters.pop('77', None)
    for section in sections.values():
        if '77' in section['capitulos']:
            section['capitulos'].remove('77')
    chapters['98'] = {'id': '98', 'titulo': 'Mercancías con tratamiento especial', 'seccion_id': None, 'notas': []}
    return sections, chapters


def lines(page):
    for block in page.get_text('dict', flags=pymupdf.TEXTFLAGS_TEXT)['blocks']:
        for line in block.get('lines', []):
            spans = [s for s in line['spans'] if s['text'].strip()]
            if spans:
                yield spans[0]['origin'][0], spans[0]['origin'][1], clean(''.join(s['text'] for s in spans))


def table_rows(page):
    borders = [(rect.x0, rect.y0, rect.y1)
               for drawing in page.get_drawings()
               for kind, rect, *_ in drawing['items']
               if kind == 're' and .2 < rect.width < .8 and rect.height > 4]
    # An interior separator repeats for every row even when the code or observation cells are merged.
    counts = Counter(round(x, 1) for x, _, _ in borders if 90 < x < 175)
    if not counts:
        return []
    rows = {}
    for x, start, end in borders:
        if 90 < x < 175:
            rows[(round(start, 1), round(end, 1))] = x
    spans = list(lines(page))
    results = []
    for (start, end), separator in sorted(rows.items()):
        limits = [separator]
        for lower, upper in [(240, 319), (319, 345), (365, 450)]:
            options = Counter(round(x, 1) for x, a, b in borders
                              if lower <= x < upper and a < end and b > start)
            if not options:
                options = Counter(round(x, 1) for x, _, _ in borders if lower <= x < upper)
            limits.append(options.most_common(1)[0][0] if options else (lower + upper) / 2)
        columns = [[] for _ in range(5)]
        for x, y, value in sorted(spans, key=lambda span: (round(span[1], 1), span[0])):
            if start <= y < end and 48 < x < 575:
                index = sum(x > limit for limit in limits)
                columns[index].append(value)
        values = [' '.join(column) for column in columns]
        if any(values):
            results.append((start, end, values))
    return results


def duty_fields(raw):
    if re.fullmatch(NUMBER, raw.rstrip('%').strip()):
        return float(raw.rstrip('%').replace(',', '.')), False, None
    match = SPECIFIC.fullmatch(raw)
    if match:
        rate = match['rate']
        unit = re.sub(r'^(?:/|por\s+)', '', match['unit'], flags=re.I).rstrip('.')
        divisor = 2 if unit.lower() == 'c/2u' else 1
        if unit.lower() in ('c/u', 'c/2u'):
            unit = 'unidad'
        return (float(rate.replace(',', '.')) if rate else None, rate is not None,
                {'importe': float(match['amount'].replace(',', '.')) / divisor, 'unidad': unit})
    return None, '+' in raw and bool(re.search(r'USD|\$', raw, re.I)), None


def extract(doc):
    sections, chapters = table_of_contents(doc)
    introductory = [
        ('general', 'Consideraciones generales', 10, 10),
        ('abreviaturas', 'Abreviaturas y símbolos', 11, 11),
        ('unidades', 'Conversión de unidades físicas', 12, 12),
        ('reglas', 'Reglas generales de interpretación', 13, 14),
    ]
    front = [{'id': key, 'titulo': title, 'pagina': first, 'pagina_fin': last,
              'texto': '\n\n'.join(doc[n - 1].get_text(sort=True).strip() for n in range(first, last + 1))}
             for key, title, first, last in introductory]
    entries = {}
    groups = []
    scope = None
    section = None
    legal = None
    stack = []
    heading = None
    previous = None

    for n in range(15, len(doc) + 1):
        page = doc[n - 1]
        rows = table_rows(page)
        prose = {}
        for x, y, value in lines(page):
            if not any(start <= y < end for start, end, _ in rows):
                prose.setdefault(round(y, 1), []).append((x, value))
        for y, spans in sorted(prose.items()):
            value = ' '.join(text for _, text in sorted(spans))
            if value == str(n):
                continue
            label = SECTION.fullmatch(value)
            if label and label[1].upper() in sections:
                section = sections[label[1].upper()]
                scope, legal = section, None
                continue
            label = CHAPTER.fullmatch(value)
            if label and label[1].zfill(2) in chapters:
                scope, legal = chapters[label[1].zfill(2)], None
                scope.setdefault('pagina', n)
                if label[1] == '98':
                    section = None
                continue
            if not scope:
                continue
            title = NOTE.fullmatch(value)
            if not legal or title:
                legal = {'titulo': value if title else ('Texto de la sección' if scope is section else 'Texto del capítulo'),
                         'pagina': n, 'pagina_fin': n, 'texto': ''}
                scope['notas'].append(legal)
            if not title:
                legal['texto'] += ('\n' if legal['texto'] else '') + value
                legal['pagina_fin'] = n

        for i, (_, _, fields) in enumerate(rows):
            code_text, description, unit, duty, notes = fields
            code_match = re.match(rf"^({CODE.pattern})(?:\s+|$)", code_text)
            code = code_match[1] if code_match else code_text.replace(' ', '')
            if code_match and code_match.end() < len(code_text):
                description = clean(code_text[code_match.end():] + ' ' + description)
            if not CODE.fullmatch(code) and code:
                continue
            if not description or description.startswith('Designación de la Mercancía'):
                continue
            marks = DASHES.match(description)
            depth = len(re.findall(r'[-–—•]', marks[1])) if marks else 0
            description = description[marks.end():].strip() if marks else description
            if not description:
                continue
            if not code and not depth:
                if i <= 1 and not re.match(r'^[IVXLCDM]+\s*\.', description) and previous and previous['pagina_pdf_fin'] == n - 1:
                    previous['designacion_final'] += ' ' + description
                    previous['ruta_jerarquica'][-1] += ' ' + description
                    for key, extra in [('unidad_fisica', unit), ('arancel_raw', duty), ('observaciones', notes)]:
                        if extra:
                            previous[key] = clean(previous[key] + ' ' + extra)
                    previous['pagina_pdf_fin'] = n
                continue

            digits = code.replace('.', '')
            if digits and (not heading or heading[0] != digits[:4]):
                stack = []
                heading = (digits[:4], description)
            if not heading:
                continue
            while stack and stack[-1][0] >= depth:
                stack.pop()
            if not digits or len(digits) < 10:
                stack.append((depth, description, digits))
            if not digits:
                groups.append({'capitulo_id': heading[0][:2], 'partida_codigo': heading[0],
                               'nivel': depth, 'orden': i, 'designacion_final': description, 'pagina_pdf': n})
                continue
            if digits in entries:
                continue
            chapter = chapters.get(digits[:2])
            if not chapter:
                raise ValueError(f'Capítulo desconocido: {digits} en página {n}')
            section_id = chapter['seccion_id']
            ancestors = [label for level, label, ancestor in stack if level and ancestor != digits]
            entry = {
                'codigo': code, 'codigo_limpio': digits, 'seccion_id': section_id,
                'seccion_titulo': sections[section_id]['titulo'] if section_id else 'Capítulo especial',
                'capitulo_id': chapter['id'], 'capitulo_titulo': chapter['titulo'],
                'partida_codigo': heading[0][:2] + '.' + heading[0][2:],
                'partida_titulo': heading[1], 'ruta_jerarquica': ancestors + [description],
                'designacion_final': description, 'unidad_fisica': unit, 'arancel_raw': duty,
                'observaciones': notes, 'pagina_pdf': n, 'pagina_pdf_fin': n, 'nivel': depth, 'orden': i,
            }
            entries[digits] = entry
            previous = entry
            chapter.setdefault('pagina', n)

    for chapter in chapters.values():
        if chapter['titulo'].endswith(' y') and chapter['notas']:
            full_title = clean(chapter['notas'][0]['texto'])
            if full_title.startswith(chapter['titulo'] + ' ') and len(full_title) < len(chapter['titulo']) + 60:
                chapter['titulo'] = full_title

    for entry in entries.values():
        entry['capitulo_titulo'] = chapters[entry['capitulo_id']]['titulo']
        rate, mixed, specific = duty_fields(entry['arancel_raw'])
        entry.update(arancel_porcentaje=rate, es_arancel_mixto=mixed, arancel_especifico=specific)
    return entries, groups, sections, chapters, front


def write(path, value):
    path.write_text(json.dumps(value, ensure_ascii=False, separators=(',', ':')) + '\n', encoding='utf-8')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('pdf', type=Path)
    parser.add_argument('output', type=Path)
    parser.add_argument('--compare', type=Path, help='Existing independently validated tariff import')
    args = parser.parse_args()
    with pymupdf.open(args.pdf) as doc:
        if len(doc) != 424:
            raise ValueError(f'Se esperaban 424 páginas, se recibieron {len(doc)}')
        entries, groups, sections, chapters, front = extract(doc)

    national = [entry for code, entry in entries.items() if len(code) == 10]
    orphans = [e['codigo'] for e in national if e['partida_codigo'].replace('.', '') != e['codigo_limpio'][:4] or not e['partida_titulo'] or not e['capitulo_titulo'] or not e['ruta_jerarquica']]
    missing_columns = [e['codigo'] for e in national if not (e['unidad_fisica'] and e['arancel_raw'])]
    counts = dict(sorted(Counter(map(len, entries)).items()))
    print(f'Secciones: {len(sections)}. Capítulos: {len(chapters)}. Códigos: {counts}. Grupos sin código: {len(groups)}.')
    print(f'Huérfanos: {len(orphans)}. Sin unidad o arancel: {len(missing_columns)}. {missing_columns[:25]}')
    if args.compare:
        reference = {row['code']: row for row in json.loads(args.compare.read_text(encoding='utf-8-sig'))}
        missing = reference.keys() - entries.keys()
        extra = entries.keys() - reference.keys()
        print(f'Comparación: faltan {len(missing)} {sorted(missing)[:40]}; sobran {len(extra)} {sorted(extra)[:25]}')
        for old, new in [('description', 'designacion_final'), ('unit', 'unidad_fisica'), ('duty', 'arancel_raw'), ('notes', 'observaciones')]:
            conflicts = [(code, reference[code][old], entries[code][new]) for code in reference.keys() & entries.keys()
                         if clean(reference[code][old] or '') != clean(entries[code][new])]
            print(f'{old}: {len(conflicts)} diferencias. {sorted(conflicts)[:10]}')
    if len(sections) != 21 or len(chapters) != 97 or len(national) != 8599 or orphans or missing_columns:
        raise ValueError('El PDF no superó la validación de cobertura y jerarquía')
    args.output.mkdir(parents=True, exist_ok=True)
    write(args.output / 'arancel_partidas.json', {'subpartidas': national, 'renglones': [entry for code, entry in entries.items() if len(code) != 10], 'grupos': groups})
    write(args.output / 'arancel_notas.json', {'introduccion': front, 'secciones': list(sections.values()), 'capitulos': list(chapters.values())})


if __name__ == '__main__':
    main()
