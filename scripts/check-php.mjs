#!/usr/bin/env node
/**
 * PHP verification — real `php -l` on every template and helper, then the
 * theme's PHP tests.
 *
 *   node scripts/check-php.mjs             (also: npm run lint:php)
 *   node scripts/check-php.mjs --require   fail if no PHP can be found (CI)
 *
 * WHY THIS EXISTS. A contributor's machine may have no PHP binary — or a
 * different one from production (PHP 8.5). Without one, `check-templates.mjs`
 * can only approximate a parser by counting `<?php`/`?>` pairs and brackets.
 * That catches a truncated file; it cannot catch a stray `$`, a mistyped `::`,
 * a `match` used as an identifier, or anything else a real grammar would
 * reject — and a template only fails at request time, on the production site,
 * on the one page that renders it.
 *
 * HOW IT FINDS A PHP. In order:
 *   1. `php` on PATH             — fastest, and the version the developer has
 *   2. `docker run php:<v>-cli`  — no local install; the image must already be
 *                                  pulled. One container per phase (syntax,
 *                                  then tests) loops over every file.
 *
 *   DRE_PHP_RUNNER=docker|local  forces one of the two (e.g. to check the
 *                                production PHP 8.5 while a different PHP is on
 *                                PATH: DRE_PHP_RUNNER=docker
 *                                DRE_PHP_IMAGE=php:8.5-cli npm run lint:php)
 *   DRE_PHP_IMAGE                the image for 2. (default php:8.3-cli)
 *   DRE_SKIP_PHP_LINT=1          skip entirely, unless --require is passed.
 *                                Set only by CI's CSS job, whose PHP coverage
 *                                comes from the dedicated PHP matrix jobs.
 *
 * WHEN IT FINDS NEITHER it prints a loud warning and how to get one, and exits 0,
 * so a contributor without PHP is not blocked — but `npm run verify` is then
 * green with zero PHP checks run, which the warning says in so many words. Under
 * CI=true (every CI provider sets it) a missing PHP fails, as `--require` does:
 * a CI job either has PHP or opts out explicitly with DRE_SKIP_PHP_LINT. So the
 * check is a hard gate exactly where it can always run. That asymmetry is deliberate and stated;
 * it is NOT the accidental version this repo already had, where `lint:ini`
 * shelled out to `grep`, silently got nothing on Windows, and reported every
 * admin field as dead.
 *
 * WHAT IT DOES NOT CATCH. Syntax is not correctness. A file can parse perfectly
 * and still put the Author under "Further details" — see
 * tests/ResourceGroupsTest.php for the behavioural half.
 *
 * MISSING EXTENSIONS (mbstring, intl) are reported before anything runs, and
 * handled like a missing PHP: a failure under CI=true or --require; locally a
 * warning, and the syntax pass alone.
 */
import { join, relative, sep } from 'node:path';
import { spawn, spawnSync } from 'node:child_process';
import { availableParallelism } from 'node:os';

import { walkFiles } from './lib/files.mjs';

const ROOT = join(import.meta.dirname, '..');
const IN_CI = Boolean(process.env.CI) && process.env.CI !== 'false';
const REQUIRE_FLAG = process.argv.includes('--require');
// Under CI a missing PHP fails like --require, but DRE_SKIP_PHP_LINT still
// opts a job out (CI's CSS job, whose PHP coverage is the PHP matrix).
const REQUIRE_PHP = REQUIRE_FLAG || IN_CI;
const DOCKER_IMAGE = process.env.DRE_PHP_IMAGE ?? 'php:8.3-cli';
const RUNNER = process.env.DRE_PHP_RUNNER ?? 'auto';

if (process.env.DRE_SKIP_PHP_LINT && !REQUIRE_FLAG) {
  console.log('PHP verification: SKIPPED (DRE_SKIP_PHP_LINT is set; the PHP jobs run it with --require).');
  process.exit(0);
}

const SCAN_DIRS = ['view', 'helper', 'config', 'tests'];

const files = SCAN_DIRS.flatMap(d => [...walkFiles(join(ROOT, d), /\.(?:php|phtml)$/)]);

// --- Find a PHP -----------------------------------------------------------
//
// A runner turns a list of files into one result per file, in order:
//   lint(files) → { file, status, output }
//   run(files)  → { file, status, stdout, stderr }
// The local runner yields lazily, so test output streams as the suites end. It
// keeps a few PHPs going at once: starting one can take seconds (Windows with a
// virus scanner), and there are over a hundred files.
async function* pooled(list, args) {
  const width = Math.max(2, Math.min(6, Math.floor(availableParallelism() / 2)));
  const start = (file) => new Promise((done) => {
    const child = spawn('php', [...args, file], { stdio: ['ignore', 'pipe', 'pipe'] });
    const out = { stdout: '', stderr: '' };
    for (const stream of ['stdout', 'stderr']) {
      child[stream].setEncoding('utf8').on('data', (chunk) => { out[stream] += chunk; });
    }
    child.on('error', (error) => done({ file, status: 1, stdout: out.stdout, stderr: String(error) }));
    child.on('close', (status) => done({ file, status, ...out }));
  });
  // At most `width` are running or waiting to be read; results keep the list's order.
  const running = [];
  let next = 0;
  while (next < list.length || running.length) {
    while (next < list.length && running.length < width) running.push(start(list[next++]));
    yield await running.shift();
  }
}

function localPhp() {
  // No `shell: true`. PHP ships as a real binary on every platform (php.exe on
  // Windows), which spawn resolves from PATH directly — and running through
  // a shell would concatenate rather than escape these paths.
  const probe = spawnSync('php', ['-v'], { encoding: 'utf8' });
  if (probe.status !== 0) return null;
  const version = (probe.stdout ?? '').split('\n')[0].trim();
  return {
    label: `local php (${version})`,
    modules: () => spawnSync('php', ['-m'], { encoding: 'utf8' }).stdout ?? '',
    async *lint(list) {
      for await (const { file, status, stdout, stderr } of pooled(list, ['-l'])) {
        yield { file, status, output: stderr + stdout };
      }
    },
    run: (list) => pooled(list, []),
  };
}

// Printed after each file inside the container, so one container's combined
// output can be split back into per-file results with their exit codes.
const MARKER = '@@dre-check-php-status';

function dockerPhp() {
  const probe = spawnSync('docker', ['image', 'inspect', DOCKER_IMAGE], { encoding: 'utf8' });
  if (probe.status !== 0) return null; // not pulled; we do not pull implicitly
  const mount = `${ROOT}:/app`;
  const inContainer = (file) => '/app/' + relative(ROOT, file).split(sep).join('/');

  // Starting a container costs about a second, so one per file made this path
  // minutes long. One container loops over the whole list instead.
  const batch = (phpArgs, list) => {
    if (!list.length) return [];
    const script = `for f in "$@"; do php ${phpArgs} "$f" 2>&1; s=$?; printf '\\n${MARKER} %s\\n' "$s"; done`;
    const result = spawnSync(
      'docker',
      ['run', '--rm', '-v', mount, '-w', '/app', DOCKER_IMAGE, 'sh', '-c', script, 'sh', ...list.map(inContainer)],
      { encoding: 'utf8', maxBuffer: 256 * 1024 * 1024 },
    );
    const chunks = (result.stdout ?? '').split(new RegExp(`\\n${MARKER} (\\d+)\\n`));
    // split() with one capture group alternates output, status, output, status…
    const parsed = [];
    for (let i = 0; i + 1 < chunks.length; i += 2) {
      parsed.push({ output: chunks[i], status: Number(chunks[i + 1]) });
    }
    if (result.error || parsed.length !== list.length) {
      console.error(`PHP verification: docker ${DOCKER_IMAGE} did not report every file.`);
      console.error(result.error?.message ?? result.stderr ?? '');
      process.exit(1);
    }
    return parsed.map((entry, i) => ({ file: list[i], ...entry }));
  };

  return {
    label: `docker ${DOCKER_IMAGE}`,
    modules: () => spawnSync('docker', ['run', '--rm', DOCKER_IMAGE, 'php', '-m'], { encoding: 'utf8' }).stdout ?? '',
    lint: (list) => batch('-l', list),
    // stdout and stderr share the container's stream; report it as stdout.
    run: (list) => batch('', list).map(({ file, status, output }) => ({ file, status, stdout: output, stderr: '' })),
  };
}

const php =
  RUNNER === 'local' ? localPhp()
  : RUNNER === 'docker' ? dockerPhp()
  : localPhp() ?? dockerPhp();

if (!php) {
  const message = [
    `PHP verification: no PHP binary available${RUNNER === 'auto' ? '' : ` (DRE_PHP_RUNNER=${RUNNER})`} — SKIPPED.`,
    '',
    '  No template was parsed and no PHP test ran: this run says nothing about',
    '  the PHP, however green the rest of it is.',
    '',
    '  Get one, cheapest first:',
    '    winget install PHP.PHP.8.3            # Windows, ~30s, then reopen the shell',
    '    brew install php                      # macOS',
    '    sudo apt install php-cli              # Debian/Ubuntu',
    `    docker pull ${DOCKER_IMAGE}                # no local install`,
    '',
    '  CI fails here instead (CI=true, or --require), so a syntax error still cannot reach a release.',
  ].join('\n');

  if (REQUIRE_PHP) {
    console.error(message.replace('SKIPPED.', `REQUIRED${IN_CI ? ' (CI=true)' : ''} but not found.`));
    process.exit(1);
  }
  const rule = '!'.repeat(78);
  console.warn(`
${rule}
${message}
${rule}
`);
  process.exit(0);
}

console.log(`PHP verification: using ${php.label} on ${files.length} file(s).`);

// --- 0. Extensions --------------------------------------------------------
//
// The helpers call mb_* functions and NumberFormatter, so a PHP without
// mbstring or intl (a Windows build with no php.ini loads neither) parses
// every file and then dies mid-suite on "Call to undefined function", which
// reads as a theme bug. Asked up front instead, and treated like a missing
// PHP: a failure under CI=true or --require, a loud warning and no behaviour
// suites locally. `php -l` needs no extension, so the syntax pass still runs.
const REQUIRED_EXTENSIONS = ['mbstring', 'intl'];
const loaded = new Set(php.modules().split(/\r?\n/).map((line) => line.trim().toLowerCase()));
const missingExtensions = REQUIRED_EXTENSIONS.filter((name) => !loaded.has(name));
if (missingExtensions.length) {
  const message = [
    `PHP verification: ${php.label} lacks the ${missingExtensions.join(' and ')} extension${missingExtensions.length > 1 ? 's' : ''} the PHP tests need.`,
    '',
    '  `php --ini` names the php.ini in use (or "(none)"). Enable them there:',
    ...missingExtensions.map((name) => `    extension=${name}`),
    '  with extension_dir pointing at the ext/ folder of that PHP; or set PHPRC',
    '  to a directory holding such a php.ini.',
  ].join('\n');
  if (REQUIRE_PHP) {
    console.error(message);
    process.exit(1);
  }
  const rule = '!'.repeat(78);
  console.warn(`\n${rule}\n${message}\n\n  Checking syntax only: NO PHP behaviour suite runs in this pass.\n${rule}\n`);
}

// --- 1. Syntax ------------------------------------------------------------
const syntaxErrors = [];
for await (const { file, status, output } of php.lint(files)) {
  if (status !== 0) {
    const detail = output
      .split('\n')
      .filter((l) => l.trim() && !/^No syntax errors/.test(l))
      .join('\n      ');
    syntaxErrors.push(`${relative(ROOT, file).split(sep).join('/')}\n      ${detail}`);
  }
}

if (syntaxErrors.length) {
  console.error(`\nPHP syntax: ${syntaxErrors.length} file(s) failed to parse\n`);
  for (const e of syntaxErrors) console.error('  ' + e);
  process.exit(1);
}
console.log(`PHP syntax: clean (${files.length} files parsed).`);
if (missingExtensions.length) {
  console.warn(`PHP tests: SKIPPED (no ${missingExtensions.join(', ')}).`);
  process.exit(0);
}

// --- 2. Behaviour ---------------------------------------------------------
// OmekaCompatibilityTest needs an unpacked official Omeka release and is run
// by its dedicated CI job. The dependency-free suites run everywhere else.
const tests = files.filter((f) => /Test\.php$/.test(f) && !f.endsWith('OmekaCompatibilityTest.php'));
let failed = 0;
for await (const { status, stdout, stderr } of php.run(tests)) {
  process.stdout.write(stdout);
  if (status !== 0) {
    process.stderr.write(stderr);
    failed++;
  }
}

if (failed) {
  console.error(`\nPHP tests: ${failed} of ${tests.length} failed.`);
  process.exit(1);
}
if (tests.length) {
  console.log(`PHP tests: ${tests.length} suite(s) passed.`);
}
