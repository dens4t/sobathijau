import { copyFile } from 'node:fs/promises';
import { build } from 'vite';

// Laravel's public directory also contains PHP and previous builds.
await build({ publicDir: false });
for (const file of ['logo.png', 'favicon.png', 'favicon.ico', 'robots.txt']) {
  await copyFile(`public/${file}`, `dist/${file}`);
}
