import { network } from './road-network.js';

let graph;
let profile;
let calculate;

self.onmessage = async ({data}) => {
    const {origin, destination, mode, asset, id} = data;
    try {
        graph ??= (async () => {
            const response = await fetch(asset, {credentials:'omit', referrerPolicy:'no-referrer'});
            if (!response.ok) throw new Error();
            const stream = response.body.pipeThrough(new DecompressionStream('gzip'));
            return new Response(stream).json();
        })();
        const dataSet = await graph;
        if (mode !== profile) {
            calculate = network(dataSet,mode === 'walking');
            profile = mode;
        }
        self.postMessage({id,result:calculate(origin,destination)});
    } catch {
        graph = null;
        self.postMessage({id,error:true});
    }
};
