// Scheduled only. The login may delete through three filtered views, never read coordinates.
const queries = ['locations', 'invites', 'notices'].map(kind => ({
    query: 'DELETE FROM lakbay_scheduler.expired_circle_' + kind,
    params: [],
}));

export default {
    async scheduled(_event, env) {
        const secret = env.EXPIRY_DATABASE_URL?.trim();
        if (!secret) throw new Error('Missing expiry credential');
        const connection = new URL(secret);
        if (connection.protocol !== 'postgresql:' || connection.username !== 'lakbay_expiry'
            || !connection.hostname.endsWith('.neon.tech') || connection.pathname !== '/neondb') {
            throw new Error('Invalid expiry configuration');
        }

        let failure = 'network';
        for (let attempt = 0; attempt < 3; attempt++) {
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 12000);
            try {
                const response = await fetch('https://' + connection.hostname + '/sql', {
                    method: 'POST',
                    redirect: 'manual',
                    headers: {'Content-Type':'application/json', 'Neon-Connection-String':secret,
                        'Neon-Raw-Text-Output':'true', 'Neon-Array-Mode':'true'},
                    body: JSON.stringify({queries}),
                    signal: controller.signal,
                });
                failure = 'HTTP ' + response.status;
                if (response.ok) {
                    const {results} = await response.json();
                    if (results?.length === queries.length && results.every(r => r.command === 'DELETE')) return;
                } else if (response.status < 500 && ![408,429].includes(response.status)) {
                    break;
                }
            } catch (error) {
                failure = controller.signal.aborted ? 'timeout' :
                    /header/i.test(error.message) ? 'invalid header' :
                    /redirect/i.test(error.message) ? 'redirect' :
                    /URL/i.test(error.message) ? 'invalid URL' :
                    error instanceof TypeError ? 'request type' : 'network';
                // Never log database responses, connection details or row data.
            } finally {
                clearTimeout(timeout);
            }
            if (attempt < 2) await new Promise(resolve => setTimeout(resolve, 1000 * (attempt + 1)));
        }
        throw new Error('Expiry transaction failed: ' + failure);
    },
};
