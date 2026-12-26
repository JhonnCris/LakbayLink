// Coordinates remain in the worker. Only the same public road snapshot is fetched for each visitor.
const north = 110600;
const east = 110480; // metres per degree near 7° N
const radians = Math.PI / 180;
const distance = (a,b) => Math.hypot((a[0]-b[0])*north, (a[1]-b[1])*east);
const bearing = (a,b) => Math.atan2((b[1]-a[1])*east, (b[0]-a[0])*north) / radians;

function measure(path, segment, names, walk) {
    const steps = [];
    let meters = 0, seconds = 0, lastHeading;
    for (let i = 1; i < path.length; i++) {
        const a = path[i-1], b = path[i];
        const length = distance(a,b);
        if (length < 0.05) continue;
        const [, label, , speed, stairs] = segment[i-1];
        meters += length;
        seconds += length * 3.6 / (walk ? (stairs ? 2 : 4.5) : speed);
        const heading = bearing(a,b);
        const angle = lastHeading == null ? 0 : (heading - lastHeading + 540) % 360 - 180;
        lastHeading = heading;
        let step = steps.at(-1);
        if (!step || step.name !== names[label] || step.stairs !== stairs || Math.abs(angle) >= 55) {
            const action = !step ? 'start' : Math.abs(angle) < 30 ? 'straight'
                : Math.abs(angle) > 155 ? 'reverse' : angle < 0 ? 'left' : 'right';
            step = {name:names[label], action, stairs, meters:0};
            steps.push(step);
        }
        step.meters += length;
    }
    return {path, steps, meters, seconds};
}

class Queue {
    items = [];
    push(id, value) {
        let i = this.items.length;
        while (i) {
            const parent = (i-1) >> 1;
            if (this.items[parent][1] <= value) break;
            this.items[i] = this.items[parent];
            i = parent;
        }
        this.items[i] = [id,value];
    }
    pop() {
        const items = this.items;
        const first = items[0], tail = items.pop();
        if (items.length) {
            let i = 0;
            while (2*i+1 < items.length) {
                let child = 2*i+1;
                if (items[child+1]?.[1] < items[child][1]) child++;
                if (items[child][1] >= tail[1]) break;
                items[i] = items[child];
                i = child;
            }
            items[i] = tail;
        }
        return first;
    }
}

export function network(data, walking) {
    const points = data.points.map(([lat,lng]) => [7+lat/1e6,125+lng/1e6]);
    const count = data.ways.reduce((n,w)=>n+2*(w.length-6),0);
    const first = new Int32Array(points.length).fill(-1);
    const next = new Int32Array(count), to = new Int32Array(count), road = new Uint32Array(count);
    const weights = new Float64Array(count);
    const restrictions = new Map();
    for (const rule of data.restrictions) {
        const way = rule[0].at(-1);
        if (!restrictions.has(way)) restrictions.set(way, []);
        restrictions.get(way).push(rule);
    }
    let size = 0;
    for (let index=0; index<data.ways.length; index++) {
        const way = data.ways[index];
        const mask = (way[2] >> (walking ? 2 : 0)) & 3;
        if (!mask) continue;
        const speed = walking ? (way[4] ? 2 : 4.5) : way[3];
        for (let j=6; j<way.length; j++) {
            const a = way[j-1], b = way[j];
            const cost = distance(points[a],points[b]) / speed;
            if (!cost) continue;
            // Store both orientations together. Only permitted directions enter adjacency lists.
            for (let side=0; side<2; side++) {
                const from = side ? b : a;
                to[size] = side ? a : b;
                road[size] = index;
                if (mask & (1 << side)) {
                    next[size] = first[from];
                    first[from] = size;
                    weights[size] = cost;
                }
                size++;
            }
        }
    }

    function snap(pos, limit) {
        let closest = null;
        for (let i=0; i<size; i+=2) {
            const a = points[to[i+1]], b = points[to[i]];
            if (pos[0] < Math.min(a[0],b[0])-limit/north || pos[0] > Math.max(a[0],b[0])+limit/north
                || pos[1] < Math.min(a[1],b[1])-limit/east || pos[1] > Math.max(a[1],b[1])+limit/east) continue;
            const dx = (b[1]-a[1])*east, dy = (b[0]-a[0])*north;
            const ratio = Math.max(0,Math.min(1,((pos[1]-a[1])*east*dx+(pos[0]-a[0])*north*dy)/(dx*dx+dy*dy)));
            const point = [a[0]+ratio*dy/north, a[1]+ratio*dx/east];
            const gap = distance(point,pos);
            if (gap < limit) {
                closest = {edge:i, ratio, point, gap};
                limit = gap;
            }
        }
        return closest;
    }

    return function route(origin, destination) {
        const start = snap(origin, 140), end = snap(destination, 180);
        if (!start || !end) return null;
        const prev = new Int32Array(size).fill(-1);
        const best = new Float64Array(size).fill(Infinity);
        const queue = new Queue();
        const wayOf = e => data.ways[road[e]][0];
        function blocked(inEdge, outEdge) {
            if (walking) return false;
            if ((inEdge ^ 1) === outEdge) return true;
            const rules = restrictions.get(wayOf(inEdge));
            if (!rules) return false;
            for (const [sequence,via,target,only] of rules) {
                if (via !== -1 && via !== to[inEdge]) continue;
                if (target === sequence[0] && sequence.length === 1 && !only) continue; // U-turns already rejected
                if (via === -1 && wayOf(outEdge) === wayOf(inEdge)) continue;
                let cursor = inEdge;
                for (let i=sequence.length-1; i>0 && cursor>=0; i--) {
                    while (cursor>=0 && wayOf(cursor) === sequence[i]) cursor = prev[cursor];
                    if (cursor>=0 && wayOf(cursor) !== sequence[i-1]) cursor = -1;
                }
                if (cursor>=0 && (wayOf(outEdge) === target) !== only) return true;
            }
            return false;
        }

        // Edge-based Dijkstra. Exact projected endpoints avoid charging the whole first/last street.
        let goal = Infinity, last = -1, tail = -1;
        for (const side of [0,1]) {
            const edge = start.edge+side;
            if (!weights[edge]) continue;
            const remaining = side ? start.ratio : 1-start.ratio;
            const delta = side ? start.ratio-end.ratio : end.ratio-start.ratio;
            if (start.edge===end.edge && delta>=0) {
                goal = delta*weights[edge];
                tail = edge;
            }
            best[edge] = remaining*weights[edge];
            queue.push(edge,best[edge]);
        }
        while (queue.items.length) {
            const [edge,cost] = queue.pop();
            if (cost >= goal) break;
            if (cost > best[edge]) continue;
            const node = to[edge];
            if (distance(points[node],end.point)<0.05) {
                goal = cost;
                last = edge;
                tail = -1;
                break;
            }
            for (let e=first[node]; e!==-1; e=next[e]) {
                if (blocked(edge,e)) continue;
                if ((e & ~1) === end.edge) {
                    const total = cost + weights[e] * (e & 1 ? 1-end.ratio : end.ratio);
                    if (total < goal) { goal=total; last=edge; tail=e; }
                }
                const g = cost + weights[e];
                if (g < best[e] && g < goal) {
                    best[e] = g;
                    prev[e] = edge;
                    queue.push(e,g);
                }
            }
        }
        if (!Number.isFinite(goal)) return null;
        const path = [], segments = [];
        for (let e=last; e>=0; e=prev[e]) {
            path.push(points[to[e]]);
            segments.push(data.ways[road[e]]);
        }
        path.push(start.point);
        path.reverse();
        segments.reverse();
        if (tail>=0) {
            path.push(end.point);
            segments.push(data.ways[road[tail]]);
        }
        const result = measure(path, segments, data.names, walking);
        return result.meters > 1 ? {...result, startGap:start.gap, endGap:end.gap, date:data.date.slice(0,10)} : null;
    };
}
