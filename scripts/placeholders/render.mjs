/*
 * Renders stand-in product photographs for the demonstration catalogue.
 *
 * The garment shapes and the fabric drape are ported from Plate in
 * design-reference/source/components.jsx, so seeded products look like the
 * reference screens. DESIGN section 10 keeps Plate out of the store itself:
 * these are only image files, which go through StoreProductImage like any
 * upload and are never used in production.
 *
 * Usage: node scripts/placeholders/render.mjs jobs.json
 * jobs.json: [{ "out": "/tmp/a.png", "garment": "dress", "view": "front",
 *               "tone": "#6b4a36", "ground": "beige", "width": 1200 }]
 */
import { readFileSync, writeFileSync } from 'node:fs';
import { Resvg } from '@resvg/resvg-js';

/* The theme's grounds (design-reference/theme.css). */
const GROUNDS = {
    beige: '#e4dccf',
    ivory: '#f4f1ea',
    sand: '#c8b9a3',
    charcoal: '#2c2a28',
};

const SHAPES = {
    dress: {
        front: 'M118 62 L124 62 Q150 118 176 62 L182 62 L190 112 Q184 150 190 176 Q222 262 232 356 Q150 372 68 356 Q78 262 110 176 Q116 150 110 112Z',
        back: 'M118 62 L124 62 Q150 168 176 62 L182 62 L190 122 Q184 152 190 176 Q222 262 232 356 Q150 372 68 356 Q78 262 110 176 Q116 152 110 122Z',
    },
    shirt: {
        front: 'M124 76 L150 104 L176 76 Q206 84 222 98 L254 218 L222 228 L206 164 L208 306 Q150 316 92 306 L94 164 L78 228 L46 218 L78 98 Q94 84 124 76Z',
        back: 'M124 76 Q150 86 176 76 Q206 84 222 98 L254 218 L222 228 L206 164 L208 306 Q150 316 92 306 L94 164 L78 228 L46 218 L78 98 Q94 84 124 76Z',
    },
    top: {
        front: 'M106 92 L122 92 Q150 150 178 92 L194 92 Q194 138 212 158 Q204 220 208 286 Q150 296 92 286 Q96 220 88 158 Q106 138 106 92Z',
        back: 'M106 92 L122 92 Q150 122 178 92 L194 92 Q194 138 212 158 Q204 220 208 286 Q150 296 92 286 Q96 220 88 158 Q106 138 106 92Z',
    },
    trousers: {
        front: 'M108 56 L192 56 Q206 120 212 200 L222 358 L160 362 L150 168 L140 362 L78 358 L88 200 Q94 120 108 56Z',
        back: 'M108 52 L192 56 Q208 120 214 200 L224 358 L162 362 L150 180 L138 362 L76 358 L86 200 Q92 120 108 52Z',
    },
    skirt: {
        front: 'M114 84 L186 84 Q204 150 214 220 L226 338 Q150 352 74 338 L86 220 Q96 150 114 84Z',
        back: 'M114 84 L186 84 Q204 150 214 220 L226 338 L158 344 L150 260 L142 344 L74 338 L86 220 Q96 150 114 84Z',
    },
    bag: {
        front: 'M66 190 Q104 214 150 210 Q196 214 234 190 Q256 262 228 306 Q150 330 72 306 Q44 262 66 190Z',
        back: 'M62 200 Q150 190 238 200 Q256 262 228 306 Q150 330 72 306 Q44 262 62 200Z',
    },
};

const rgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));

/* Lighten (k > 0) or darken (k < 0) a colour. */
const shade = (hex, k) =>
    '#' +
    rgb(hex)
        .map((v) => Math.round(k < 0 ? v * (1 + k) : v + (255 - v) * k))
        .map((v) => Math.max(0, Math.min(255, v)).toString(16).padStart(2, '0'))
        .join('');

/* Vertical bands that sway like hanging cloth. */
function drape(tone, W, H, n, amp, seed) {
    const X = (i, y) => {
        const u = i / n;
        const v = y / H;
        return (
            (W + 80) * u -
            40 +
            amp * Math.sin(v * 3.1 + u * 5 + seed) +
            amp * 0.5 * Math.sin(v * 5.3 - u * 9 + seed * 2)
        );
    };
    const ys = Array.from({ length: 9 }, (_, k) => (k * H) / 8);
    let out = '';

    for (let i = 0; i < n; i++) {
        const u = i / n;
        const l =
            Math.sin(u * 23 + seed) * 0.55 +
            Math.sin(u * 51 + seed * 3) * 0.3 +
            Math.sin(u * 9) * 0.3;
        const fill = shade(tone, l > 0 ? l * 0.2 : l * 0.3);
        const a = ys.map((y) => `${X(i, y).toFixed(1)} ${y.toFixed(1)}`);
        const b = ys
            .map((y) => `${X(i + 3, y).toFixed(1)} ${y.toFixed(1)}`)
            .reverse();
        out += `<path d="M${a.concat(b).join('L')}Z" fill="${fill}"/>`;
    }

    return out;
}

function svg({ garment, view, tone, ground }) {
    const bg = GROUNDS[ground] ?? GROUNDS.beige;

    // Wide campaign drape, for collection headers.
    if (garment === 'drape') {
        return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1600 800" width="1600" height="800" preserveAspectRatio="xMidYMid slice"><rect width="1600" height="800" fill="${bg}"/>${drape(tone, 1600, 800, 190, 70, 1.4)}</svg>`;
    }

    // A close view of the cloth fills the frame.
    if (view === 'detail' || garment === 'cloth') {
        return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 400" width="300" height="400"><rect width="300" height="400" fill="${bg}"/>${drape(tone, 300, 400, 90, 22, 2.2)}</svg>`;
    }

    const shape = SHAPES[garment]?.[view] ?? SHAPES[garment]?.front;

    if (!shape) {
        throw new Error(`Unknown garment "${garment}"`);
    }

    let body = `<rect width="300" height="400" fill="${bg}"/>`;
    body += `<defs><clipPath id="g"><path d="${shape}"/></clipPath></defs>`;

    if (garment === 'bag') {
        body += `<path d="M92 204 Q98 92 150 92 Q202 92 208 204" fill="none" stroke="${shade(tone, -0.15)}" stroke-width="9"/>`;
    }

    body += `<g clip-path="url(#g)">${drape(tone, 300, 400, 74, garment === 'trousers' ? 5 : 11, view === 'back' ? 3.3 : 0.7)}`;

    if (garment === 'trousers' || garment === 'skirt') {
        body += `<rect x="80" y="${garment === 'skirt' ? 80 : 50}" width="140" height="17" fill="${shade(tone, -0.12)}"/>`;
    }

    if (garment === 'shirt' && view === 'front') {
        body += `<path d="M150 104V312" stroke="${shade(tone, -0.32)}" stroke-width="1.2"/>`;
    }

    body += '</g>';

    if (garment === 'shirt' && view === 'front') {
        body += `<path d="M124 76L150 104L138 124L112 82ZM176 76L150 104L162 124L188 82Z" fill="${shade(tone, 0.1)}" stroke="${shade(tone, -0.22)}" stroke-width=".8"/>`;
    }

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 400" width="300" height="400">${body}</svg>`;
}

const jobs = JSON.parse(readFileSync(process.argv[2], 'utf8'));

for (const job of jobs) {
    const png = new Resvg(svg(job), {
        fitTo: { mode: 'width', value: job.width ?? 1200 },
    })
        .render()
        .asPng();
    writeFileSync(job.out, png);
}

process.stdout.write(`${jobs.length}\n`);
