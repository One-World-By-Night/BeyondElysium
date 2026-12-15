#!/usr/bin/env python3
"""Builds the four General blocks and takes their entries out of the creature blocks that carry them unchanged.

    tools/catalog/build_general.py           # writes the files
    tools/catalog/build_general.py --check   # reports, writes nothing

The General names for each family (abilities, backgrounds, merits, flaws) are Grapevine's generic menus plus the names
`rulings/general-lists.json` adds. For each name, every creature block's copy is compared on everything but its
provenance text (`source`, `note`); the most common copy across the creature blocks (the Various blocks, which carry
nearly every name, do not vote) becomes the General entry, its `source` and `note` the distinct parts of every copy
like it. A creature block drops each copy equal to the General entry and keeps any copy that differs, so its own entry
still wins by name, and names `includes: ["general-<family>"]`.

A block that already includes its General block is first put back together (its own entries, then the General
entries it does not hold), so a second run reads the same lists as the first and writes the same files.

Before writing, every creature block is checked: its own entries with the General entries it does not hold must give
back every entry it held, unchanged but for `source` and `note`. Names it gains from the General list are counted.
"""

import json
import sys
import unicodedata
import xml.etree.ElementTree as ET
from collections import Counter, OrderedDict

import catalog_io as io

FAMILIES = ['abilities', 'backgrounds', 'merits', 'flaws']
TEXT = {'name', 'source', 'note'}
DEFAULTS = {'cost': None, 'tier': None, 'group': None, 'subgroup': None, 'description': None, 'approval': None,
            'reason': None, 'approval_by_value': [], 'prerequisites': [], 'allow_multiples': False}
RULINGS = io.CODE_ROOT / 'tools' / 'catalog' / 'rulings' / 'general-lists.json'
GVM = io.CODE_ROOT / 'tools' / 'catalog' / 'source' / 'Grapevine Menus XML.gvm'
BLOCKS = io.CATALOG / 'blocks'
TOOL = 'tools/catalog/build_general.py'


def key(name):
    """The name as the plugin matches it: trimmed, lower case."""
    return (name or '').strip().lower()


def loose(name):
    """The name with accents, case, spaces and punctuation gone, to find two spellings of one entry."""
    s = unicodedata.normalize('NFKD', name or '')
    return ''.join(c for c in s if c.isalnum()).casefold()


def mechanics(item):
    """Everything about an entry but its name and provenance text, with absent and default values alike."""
    out = {}
    for k, v in item.items():
        if k in TEXT:
            continue
        if k in DEFAULTS and v == DEFAULTS[k]:
            continue
        out[k] = v
    return json.dumps(out, sort_keys=True, ensure_ascii=False)


def parts(text):
    return [p.strip() for p in (text or '').split(';') if p.strip()]


def joined(values):
    seen = []
    for v in values:
        for p in parts(v):
            if p not in seen:
                seen.append(p)
    return '; '.join(seen) if seen else None


# --- Reading and writing ----------------------------------------------------------------------------------------

def read(path):
    return json.loads(path.read_text(encoding='utf-8'), object_pairs_hook=OrderedDict)


def write(path, data):
    path.write_text(json.dumps(data, indent=2, ensure_ascii=False) + '\n', encoding='utf-8')


# --- The lists ---------------------------------------------------------------------------------------------------

def general_names(family, ruling, menus):
    names = []
    for menu in ruling['grapevine_menus']:
        names += [i.get('name') for i in menus[menu].findall('item')]
    names += ruling['added']
    out, seen = [], set()
    for n in names:
        if key(n) not in seen:
            seen.add(key(n))
            out.append(n)
    return out


def creature_blocks(family):
    out = {}
    for path in sorted(BLOCKS.glob(f'*-{family}.json')):
        stem = path.stem
        if stem.startswith('general-') or stem.startswith('met-'):
            continue
        out[stem] = path
    return out


def expanded(own_items, general_items):
    held = {key(i['name']) for i in own_items}
    return list(own_items) + [i for i in general_items if key(i['name']) not in held]


def build(family, ruling, menus, report):
    slug = ruling['slug']
    general_path = BLOCKS / f'{slug}.json'
    previous = read(general_path)['definition']['items'] if general_path.exists() else []

    blocks = {}
    for stem, path in creature_blocks(family).items():
        data = read(path)
        definition = data['definition']
        items = list(definition['items'])
        if slug in (definition.get('includes') or []):
            items = expanded(items, previous)
        blocks[stem] = {'path': path, 'data': data, 'before': items}

    names = general_names(family, ruling, menus)
    voters = [s for s in blocks if not s.startswith('various-')]
    general, missing, spellings, split, added = [], [], [], [], []
    fresh = {key(e['name']): io.trait_item(e) for e in ruling.get('new_entries', [])}
    ties = {key(n): c for n, c in ruling.get('tie_costs', {}).items()}
    unused = sorted(set(fresh) - {key(n) for n in names})
    if unused:
        raise SystemExit(f'{family}: new entries not on the General list: {unused}')
    for name in names:
        copies = [(s, i) for s in voters for i in blocks[s]['before'] if key(i['name']) == key(name)]
        if not copies:
            entry = fresh.get(key(name))
            if entry is None:
                others = sorted({i['name'] for s in voters for i in blocks[s]['before'] if loose(i['name']) == loose(name)})
                missing.append((name, others))
            else:
                general.append(entry)
                added.append(entry['name'])
            continue
        votes = Counter(mechanics(i) for _, i in copies)
        best = max(votes.values())
        tied = [m for m, n in votes.items() if n == best]
        prefer = ties.get(key(name))
        winner = next((mechanics(i) for _, i in copies if mechanics(i) in tied and i.get('cost') == prefer), None) \
            or next(mechanics(i) for _, i in copies if mechanics(i) in tied)
        chosen = [i for _, i in copies if mechanics(i) == winner]
        spelling = Counter(i['name'] for i in chosen).most_common(1)[0][0]
        entry = OrderedDict()
        for k, v in chosen[0].items():
            entry[k] = v
        entry['name'] = spelling
        entry['source'] = joined(i.get('source') for i in chosen)
        entry['note'] = joined(i.get('note') for i in chosen)
        general.append(io.ordered(entry, io.TRAIT_ITEM_ORDER))
        if len({i['name'] for _, i in copies}) > 1:
            spellings.append((spelling, sorted({i['name'] for _, i in copies})))
        if len(votes) > 1:
            split.append((spelling, len(chosen), len(copies), len(tied)))
    general.sort(key=lambda i: i['name'].lower())
    by_key = {key(i['name']): i for i in general}

    flags = Counter()
    for b in blocks.values():
        d = b['data']['definition']
        flags[json.dumps({k: v for k, v in d.items() if k not in ('items', 'includes')}, sort_keys=True)] += 1
    general_flags = json.loads(flags.most_common(1)[0][0], object_pairs_hook=OrderedDict)

    stats = {}
    for stem, b in blocks.items():
        own = [i for i in b['before']
               if key(i['name']) not in by_key or mechanics(i) != mechanics(by_key[key(i['name'])])]
        after = {key(i['name']): i for i in expanded(own, general)}
        for i in b['before']:
            got = after.get(key(i['name']))
            if got is None or mechanics(got) != mechanics(i):
                raise SystemExit(f'{stem}: {i["name"]} would not read back unchanged')
        before_keys = {key(i['name']) for i in b['before']}
        gains = sorted(after[k]['name'] for k in after if k not in before_keys)
        near = sorted(g for g in gains if any(loose(g) == loose(i['name']) for i in b['before']))
        kept = sorted(i['name'] for i in own if key(i['name']) in by_key)
        stats[stem] = {'before': len(b['before']), 'own': len(own), 'moved': len(b['before']) - len(own),
                       'kept_different': kept, 'gains': gains, 'near_spellings': near}
        b['own'] = own

    report[family] = {'general': len(general), 'names': len(names), 'added': added, 'missing': missing, 'spellings': spellings,
                      'split': split, 'blocks': stats}
    return slug, general, general_flags, blocks


def apply(family, ruling, slug, general, general_flags, blocks):
    definition = OrderedDict()
    for k, v in general_flags.items():
        definition[k] = v
    definition['items'] = general
    io.TOOL = TOOL
    io.write('blocks', slug, ruling['name'], 'block', io.ordered(definition, io.TRAIT_DEF_ORDER + ['items']),
             [f'Grapevine Menus XML.gvm: the generic menus {", ".join(chr(34) + m + chr(34) for m in ruling["grapevine_menus"])}',
              'Each entry as the creature blocks carried it before they named this block; the most common copy',
              'rulings/general-lists.json: ' + ruling['evidence']],
             section_type='trait_list',
             notes='Every creature block of this family names this block under `includes`: its own entries come first and an entry of its own wins over the General entry of the same name.')
    for stem, b in blocks.items():
        data = b['data']
        old = data['definition']
        new = OrderedDict()
        for k, v in old.items():
            if k == 'items':
                new['includes'] = [slug]
                new['items'] = b['own']
            elif k != 'includes':
                new[k] = v
        data['definition'] = new
        write(b['path'], data)


def main():
    check = '--check' in sys.argv
    rulings = json.load(open(RULINGS), object_pairs_hook=OrderedDict)
    menus = {m.get('name'): m for m in ET.parse(GVM).getroot().iter('menu')}
    report, built = {}, {}
    for family in FAMILIES:
        built[family] = build(family, rulings[family], menus, report)
    if not check:
        for family in FAMILIES:
            apply(family, rulings[family], *built[family])
    print(json.dumps(report, indent=1, ensure_ascii=False))


if __name__ == '__main__':
    main()
