import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { gunzipSync } from 'node:zlib';
import { network } from '../../resources/js/road-network.js';

const sample = {
    names:['Street', 'Crossing'], date:'2026-12-26',
    points:[[0,0],[0,2000],[2000,2000]],
    ways:[[0,0,13,20,0,0,1], [1,1,15,20,0,1,2]],
    restrictions:[[[0],1,1,false]],
};
const from = [7,125.0005], forward = [7,125.0015], around = [7.001,125.002];

test('projected endpoints follow one-way travel and turn restrictions', () => {
    const drive = network(sample,false);
    const walk = network(sample,true);
    assert.ok(Math.abs(drive(from,forward).meters-110.48) < 0.1);
    assert.equal(drive(forward,from),null);
    assert.ok(walk(forward,from));
    assert.equal(drive(from,around),null);
    assert.equal(walk(from,around).steps[1].action,'left');
    assert.equal(drive([7,125.1],around),null);
    assert.equal(walk([NaN,125],around),null);
    assert.equal(drive(from,from),null);
});

test('bundled roads connect central Davao without inventing a ferry crossing', () => {
    const data = JSON.parse(gunzipSync(readFileSync(new URL('../../resources/roads.bin',import.meta.url))));
    const {places} = JSON.parse(readFileSync(new URL('../../resources/map-locations.json',import.meta.url)));
    const museum = places['national-museum-of-the-philippines-davao-museo-dabawenyo-db8e8e'];
    const island = places['club-samal-resorts-030142'];
    for (const walking of [false,true]) {
        const route = network(data,walking);
        const start = [7.06456,125.60869];
        const result = route(start,[museum.lat,museum.lng]);
        assert.ok(result.meters > 600 && result.meters < 4000 && result.seconds > 0);
        assert.ok(result.path.length > 5 && result.steps.length > 1);
        assert.ok(Math.abs(result.steps.reduce((n,s)=>n+s.meters,0) - result.meters) < 0.01);
        assert.equal(route(start,[island.lat,island.lng]),null);
    }
});
