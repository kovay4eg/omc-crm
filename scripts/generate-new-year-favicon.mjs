import fs from 'node:fs/promises';
import os from 'node:os';
import path from 'node:path';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const modulesRoot = process.env.CODEX_NODE_MODULES ?? path.join(
    os.homedir(), '.cache', 'codex-runtimes', 'codex-primary-runtime', 'dependencies', 'node', 'node_modules',
);
const sharp = require(path.join(modulesRoot, 'sharp'));
const source = await fs.readFile(new URL('../public/images/main-logo-desktop-svg.svg', import.meta.url), 'utf8');

// Keep the official emblem and its shading; omit the separate wordmark to
// keep the icon readable at 16 pixels. The coordinate boundary comes from
// the two columns of the canonical logo's viewBox.
const mark = [...source.matchAll(/<path\b[^>]*\/>/g)]
    .map(([tag]) => tag)
    .filter(tag => {
        const match = tag.match(/transform="translate\((\d+(?:\.\d+)?),/);
        return match && Number(match[1]) < 1520;
    });
if (mark.length !== 5) throw new Error('The canonical OMC emblem paths have changed.');

// The white brim and red cap are a simplified vector version of the
// approved holiday art, with no fine detail smaller than a browser tab.
const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" role="img" aria-label="Новорічний знак ОМЦ">
  <rect x="1" y="1" width="62" height="62" rx="14" fill="#f8fbff" stroke="#cddcff"/>
  <g transform="matrix(.032 0 0 .032 -3 7)">
    ${mark.join('\n    ')}
  </g>
  <g transform="rotate(-8 44 16)">
    <path d="M28.5 17c2.2-6 6-11.4 12.1-11.4 6.2 0 10.3 4.2 11.8 10.9-3.6-2.5-7.8-2.3-12.2.1l-5.3-3.7-4.1 5.1Z" fill="#e22536"/>
    <path d="M36.7 16.6c4.5-2.8 9.1-3.7 14.2-2.1" fill="none" stroke="#adc1df" stroke-width="5.6" stroke-linecap="round"/>
    <path d="M36.7 16.4c4.5-2.8 9.1-3.7 14.2-2.1" fill="none" stroke="#fff" stroke-width="4.2" stroke-linecap="round"/>
    <circle cx="28.7" cy="18" r="2.6" fill="#fff" stroke="#adc1df" stroke-width=".8"/>
  </g>
</svg>
`;

const output = name => new URL(`../public/images/holiday/${name}`, import.meta.url);
await fs.writeFile(output('new-year-favicon.svg'), svg);
await Promise.all([32, 180].map(size => sharp(Buffer.from(svg), { density: 288 })
    .resize(size, size)
    .png({ compressionLevel: 9, palette: true, colours: 128 })
    .toFile(fileURLToPath(output(`new-year-favicon-${size}.png`)))));
