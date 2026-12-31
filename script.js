// Real PHP compiled to WebAssembly: https://github.com/seanmorris/php-wasm
// and real WordPress from https://github.com/zimindev/blog-wordpress-playground
// It runs in a separate worker, so an endless loop cannot hang the page
const workerCode = `
  const cdn = 'https://cdn.jsdelivr.net/npm/php-wasm';
  self.document = { baseURI: cdn, addEventListener() {}, querySelector: () => null };
  self.window = self;
  // the library takes one lock for the whole site; every run here is separate
  Object.defineProperty(navigator, 'locks', { value: { request: async (name, ...rest) => rest.at(-1)({ name }) } });

  onmessage = async ({ data: { code, packages } }) => {
    try {
      const extensions = ['libxml', 'dom', 'simplexml', 'mbstring', 'openssl', 'sqlite'];
      const [parts, { PhpWeb }, ...sharedLibs] = await Promise.all([
        Promise.all(packages.map((url) => fetch(url).then((r) => {
          if (!r.ok) throw new Error('WordPress did not load');
          return new Response(r.body.pipeThrough(new DecompressionStream('gzip'))).json();
        }))),
        import(cdn + '@0.2.0/PhpWeb.mjs'),
        ...extensions.map((name) => import(cdn + '-' + name + '@0.2.0/index.mjs')),
      ]);
      const php = new PhpWeb({ version: '8.4', sharedLibs });
      const print = ({ detail }) => postMessage({ text: detail.join('') });
      php.addEventListener('output', print);
      php.addEventListener('error', print);

      const { FS } = await php.binary;

      // put the site into the memory of the page
      const ready = new Set();
      for (const [path, content] of Object.entries(Object.assign({}, ...parts, { 'wp-content/plugins/demo/demo.php': code }))) {
        const folder = '/wp/' + path.slice(0, path.lastIndexOf('/') + 1);
        if (!ready.has(folder)) ready.add(folder) && FS.mkdirTree(folder);
        FS.writeFile('/wp/' + path, content.base64 ? Uint8Array.from(atob(content.base64), (c) => c.charCodeAt()) : content);
      }

      // stop endless output before it fills the memory
      const { stdout } = php.buffers;
      let bytes = 0;
      const push = stdout.push.bind(stdout);
      stdout.push = (byte) => {
        if (++bytes <= 100000) return push(byte);
        if (bytes === 100001) {
          stdout.flush();
          postMessage({ tooMuch: true });
        }
      };

      postMessage({ started: true });
      await php.run('<?php chdir("/wp"); require "/wp/play.php";');
      postMessage({ done: true });
    } catch (error) {
      postMessage({ failed: String(error) });
    }
  };
`;

const codeField = document.querySelector('#code');
const output = document.querySelector('#output');
const status = document.querySelector('#status');
const workerUrl = URL.createObjectURL(new Blob([workerCode], { type: 'text/javascript' }));
let worker, limit;

function run() {
  worker?.terminate();
  clearTimeout(limit);
  let text = '';
  status.textContent = 'Loading PHP and WordPress…';

  const finish = (message) => {
    worker.onmessage = null;
    worker.terminate();
    clearTimeout(limit);
    status.textContent = message;
    // HTML is shown in a frame with the sandbox attribute: scripts do not run there
    if (output.tagName === 'IFRAME') output.srcdoc = text;
    else output.textContent = text;
  };

  worker = new Worker(workerUrl, { type: 'module' });
  worker.onerror = () => finish('⛔ PHP did not load. Check the connection');
  worker.onmessage = ({ data }) => {
    if (data.started) {
      status.textContent = 'Running…';
      limit = setTimeout(() => finish('⛔ Stopped: it took longer than 15 seconds'), 15000);
    }
    if (data.text) text += data.text;
    if (data.tooMuch) finish('⛔ Stopped: too much output');
    if (data.failed) finish('⛔ ' + data.failed);
    if (data.done) finish('Done');
  };
  worker.postMessage({
    code: codeField.value,
    packages: ['wordpress', 'woocommerce'].map((name) => new URL(`../blog-wordpress-playground/${name}.json.gz`, location.href).href),
  });
}

document.querySelector('#run').addEventListener('click', run);
codeField.addEventListener('keydown', (event) => {
  if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
    event.preventDefault();
    run();
  }
});

