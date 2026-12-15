// Minifies the site's CSS and JS: node minify.mjs (npm run build:min). Run it after editing any of these files;
// AssetsMinifiedTest fails when a .min file is out of date.
import { execSync } from 'node:child_process';
import { createHash } from 'node:crypto';
import { readFileSync, writeFileSync } from 'node:fs';

const hashes = {};
for (const file of ['css/style.css', 'css/style.rtl.css', 'css/ar.css', 'js/main.js']) {
    const out = file.replace(/\.(css|js)$/, '.min.$1');
    execSync(`npx --yes esbuild@0.28.2 public/${file} --minify --charset=utf8 --outfile=public/${out}`, { stdio: 'inherit' });
    hashes[file] = createHash('md5').update(readFileSync(`public/${file}`, 'utf8').replace(/\r\n/g, '\n')).digest('hex');
}
writeFileSync('minified.json', JSON.stringify(hashes, null, 4) + '\n');
