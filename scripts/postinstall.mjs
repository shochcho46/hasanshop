// Server setup that runs after `npm install` (postinstall) or `npm run deploy`.
//
// It runs only when .env has APP_ENV=production (the Hostinger server) or with --force.
// On a local dev machine it is skipped, because `composer install --no-dev` would remove
// the test tools (phpunit, pint) from vendor/.
import { spawnSync } from 'node:child_process';
import { existsSync, readFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const force = process.argv.includes('--force');

function appEnv() {
    if (process.env.APP_ENV) return process.env.APP_ENV;
    const envFile = resolve(root, '.env');
    if (!existsSync(envFile)) return null;
    const line = readFileSync(envFile, 'utf8').split(/\r?\n/).find((l) => /^\s*APP_ENV\s*=/.test(l));
    return line ? line.split('=').slice(1).join('=').trim().replace(/^["']|["']$/g, '') : null;
}

const env = appEnv();

if (!force && env !== 'production') {
    console.log(`[setup] skipped (APP_ENV=${env ?? 'not set'}). Run "npm run deploy" to force it.`);
    process.exit(0);
}

if (!existsSync(resolve(root, '.env'))) {
    console.error('[setup] .env is missing. Create it (copy .env.example and fill in the values) first.');
    process.exit(1);
}

const steps = [
    { cmd: 'composer install --no-dev --optimize-autoloader --no-interaction' },
    { cmd: 'php artisan optimize:clear' },
    { cmd: 'php artisan migrate --force' },
    { cmd: 'php artisan passport:keys --force' },
    { cmd: 'npm run build' },
    { cmd: 'php artisan optimize:clear' },
];

for (const { cmd, optional } of steps) {
    console.log(`\n[setup] > ${cmd}`);
    const result = spawnSync(cmd, { cwd: root, shell: true, stdio: 'inherit' });

    if (result.status !== 0) {
        if (optional) {
            console.warn(`[setup] "${cmd}" did not succeed; continuing.`);
            continue;
        }
        console.error(`\n[setup] FAILED: "${cmd}" (exit code ${result.status ?? 'none'}). Fix the error above and run "npm run deploy" again.`);
        process.exit(result.status || 1);
    }
}

console.log('\n[setup] Done: dependencies installed, database migrated, assets built, caches warmed.');
