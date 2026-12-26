"""Build the browser route graph from one regional Overpass JSON snapshot.

Fetch as a one-time maintenance operation, never per visitor. See the ODbL
attribution in the map dialog. Run with Python 3 and the snapshot filename.
"""
import gzip
import json
import sys
from pathlib import Path

QUERY = """[out:json][timeout:100];
way["highway"~"^(motorway|trunk|primary|secondary|tertiary|motorway_link|trunk_link|primary_link|secondary_link|tertiary_link|unclassified|residential|living_street|service|pedestrian|footway|steps|path|cycleway|road)$"](6.89,125.345,7.24,125.84)->.ways;
(.ways; rel(bw.ways)["type"="restriction"];);
out body;
node(w.ways);out body;"""

# Planning speeds (km/h), capped by posted maxspeed. No traffic feed.
SPEED = dict(trunk=45, primary=35, secondary=30, tertiary=25, unclassified=20,
             residential=20, service=10, living_street=10)
PUBLIC = {'yes', 'designated', 'permissive', 'official'}


def access(tags, car):
    keys = ['motorcar', 'motor_vehicle', 'vehicle', 'access'] if car else ['foot', 'access']
    if any(key + ':conditional' in tags for key in keys):
        return False
    for key in keys:
        if key in tags:
            return tags[key] in PUBLIC
    return True


def permitted(tags, car):
    h = tags['highway']
    if not access(tags, car) or tags.get('area') == 'yes' or tags.get('construction'):
        return False
    if tags.get('ford') == 'yes' or tags.get('smoothness') == 'impassable':
        return False
    if car:
        return ((h in SPEED or h.endswith('_link')) and not h.startswith('motorway')
                and tags.get('oneway') != 'alternating' and 'oneway:conditional' not in tags
                and tags.get('service') not in ('driveway', 'parking_aisle', 'drive-through', 'emergency_access'))
    if h.startswith(('motorway', 'trunk')) or h == 'cycleway':
        return tags.get('foot') in PUBLIC
    return tags.get('sidewalk') != 'separate' and not tags.get('sac_scale')


def directions(tags, car):
    if not permitted(tags, car):
        return 0
    one = tags.get('oneway:foot') if not car else tags.get('oneway:motor_vehicle', tags.get('oneway'))
    if car and one is None and tags.get('junction') in ('circular', 'roundabout'):
        one = 'yes'
    return 1 if one in ('1', 'yes', 'true') else 2 if one == '-1' else 3


def passable(node, car):
    tags = node.get('tags', {})
    if not access(tags, car) or tags.get('ford'):
        return False
    barrier = tags.get('barrier')
    if not barrier or barrier in ('entrance', 'kerb', 'height_restrictor'):
        return True
    if not car and barrier in ('bollard', 'cycle_barrier', 'stile', 'kissing_gate'):
        return True
    return tags.get('access') in PUBLIC or tags.get('motor_vehicle' if car else 'foot') in PUBLIC


def build(data):
    if data.get('remark'):
        raise ValueError('Incomplete map snapshot')
    nodes = {n['id']: n for n in data['elements'] if n['type'] == 'node'
             and 6.89 <= n['lat'] <= 7.24 and 125.345 <= n['lon'] <= 125.84}
    ids, names, ways = {}, {'': 0}, {}
    segments, restrictions = [], []
    for way in data['elements']:
        if way['type'] != 'way':
            continue
        t = way['tags']
        car, foot = directions(t, True), directions(t, False)
        if not (car or foot):
            continue
        h = t['highway']
        speed = SPEED.get(h, 20)
        limit = t.get('maxspeed', '')
        if limit.isdigit() and int(limit):
            speed = min(speed, int(limit))
        name = t.get('name') or t.get('ref') or ''
        way_id = ways.setdefault(way['id'], len(ways))
        label = names.setdefault(name, len(names))
        path = []
        last = 0
        for a, b in zip(way['nodes'], way['nodes'][1:]):
            if a not in nodes or b not in nodes or a == b:
                path, last = [], 0
                continue
            drive = car if car and passable(nodes[a], True) and passable(nodes[b], True) else 0
            walk = foot if foot and passable(nodes[a], False) and passable(nodes[b], False) else 0
            mask = drive | (walk << 2)
            if not mask:
                path, last = [], 0
                continue
            if mask != last:
                path = [way_id, label, mask, speed, 1 if h == 'steps' else 0, ids.setdefault(a, len(ids))]
                segments.append(path)
                last = mask
            path.append(ids.setdefault(b, len(ids)))

    for rel in data['elements']:
        if rel['type'] != 'relation':
            continue
        tags = rel['tags']
        rule = (tags.get('restriction') or tags.get('restriction:conditional', '')).split(' ')[0]
        if not rule or 'motorcar' in tags.get('except', ''):
            continue
        parts = rel['members']
        start = next((ways.get(m['ref']) for m in parts if m['role'] == 'from'), None)
        end = next((ways.get(m['ref']) for m in parts if m['role'] == 'to'), None)
        via = [m for m in parts if m['role'] == 'via']
        if start is None or not via:
            continue
        node = via[0]['type'] == 'node'
        sequence = [start] if node else [start] + [ways.get(m['ref']) for m in via]
        if None in sequence or (node and via[0]['ref'] not in ids):
            continue
        restrictions.append([sequence, ids[via[0]['ref']] if node else -1, end, rule.startswith('only_')])

    points = [[round((nodes[i]['lat']-7)*1e6), round((nodes[i]['lon']-125)*1e6)] for i in ids]
    return dict(date=data['osm3s']['timestamp_osm_base'], license='© OpenStreetMap contributors, ODbL 1.0',
                names=list(names), points=points, ways=segments, restrictions=restrictions)


if __name__ == '__main__':
    network = build(json.loads(Path(sys.argv[1]).read_bytes()))
    packed = gzip.compress(json.dumps(network, separators=(',', ':')).encode(), mtime=0)
    print(len(network['points']), 'nodes,', len(network['ways']), 'ways,', len(network['restrictions']), 'turn rules,', len(packed), 'bytes')
    Path('resources/roads.bin').write_bytes(packed)
