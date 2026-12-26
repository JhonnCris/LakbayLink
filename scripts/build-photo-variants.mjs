import assert from 'node:assert/strict';
import { createHash } from 'node:crypto';
import { readFile, writeFile } from 'node:fs/promises';
import { chromium } from 'playwright';

// Offline build for reviewed Commons originals only. Never replace a source file.
const { files } = JSON.parse(await readFile('research/reports/commons-media-audit.json', 'utf8'));
const browser = await chromium.launch({ headless: true });
try {
    const page = await browser.newPage({ offline: true });
    const totals = { originals: 0, cards: 0, details: 0 };
    const hashes = new Set();
    for (const file of files) {
        assert.match(file.file_path, /^images\/destinations\/[a-z0-9-]+\.jpg$/);
        assert.ok(['cc-by-sa-4.0', 'cc0-1.0'].includes(file.code));
        const path = 'public/' + file.file_path;
        const original = await readFile(path);
        assert.ok(original.length <= 20 * 1024 * 1024 && original.readUInt16BE(0) === 0xffd8);
        assert.equal(createHash('sha1').update(original).digest('hex'), file.sha1);
        assert.ok(!hashes.has(file.sha1), 'Duplicate original');
        hashes.add(file.sha1);
        totals.originals += original.length;
        const variants = await page.evaluate(async encoded => {
            const image = new Image();
            image.src = 'data:image/jpeg;base64,' + encoded;
            await image.decode();
            const canvas = document.createElement('canvas');
            return [640, 1440].map(limit => {
                const ratio = Math.min(1, limit / Math.max(image.naturalWidth, image.naturalHeight));
                canvas.width = Math.round(image.naturalWidth * ratio);
                canvas.height = Math.round(image.naturalHeight * ratio);
                const ctx = canvas.getContext('2d');
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
                return canvas.toDataURL('image/webp', 0.82);
            });
        }, original.toString('base64'));
        for (const [i, key] of ['cards', 'details'].entries()) {
            assert.ok(variants[i].startsWith('data:image/webp;base64,'));
            const bytes = Buffer.from(variants[i].split(',')[1], 'base64');
            assert.equal(bytes.toString('ascii', 8, 12), 'WEBP');
            await writeFile(path.replace(/\.jpg$/, '.' + key + '.webp'), bytes);
            totals[key] += bytes.length;
        }
    }
    console.log(files.length, totals);
} finally {
    await browser.close();
}
