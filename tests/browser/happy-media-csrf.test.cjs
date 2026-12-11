const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/happy-cms/media-csrf.js', 'utf8');

for (const existingAxios of [false, true]) {
  class Xhr {
    open(method, url) { this.method = method; this.url = url; }
    setRequestHeader(name, value) { (this.headers ??= {})[name.toLowerCase()] = value; }
    send(body) { this.body = body; }
  }
  const window = { XMLHttpRequest: Xhr, location: { href: 'http://localhost/admin/', origin: 'http://localhost' } };
  if (existingAxios) window.axios = {};
  const document = { currentScript: { dataset: { mediaPaths: JSON.stringify(['/media/upload', '/media/folder']) } }, querySelector: () => ({ content: 'session-value' }) };
  const context = vm.createContext({ window, document, URL, Set, JSON });
  vm.runInContext(source, context);
  const original = Xhr.prototype.send;
  vm.runInContext(source, context);
  assert.equal(Xhr.prototype.send, original);
  for (const [method, url, expected] of [['POST', '/media/upload', true], ['POST', '/media/folder', true], ['POST', '/media/upload?chunk=2', true], ['GET', '/media/upload', false], ['POST', '/admin/orders', false], ['POST', 'https://other.example/media/upload', false]]) {
    const request = new Xhr(); request.open(method, url); request.send('body');
    assert.equal(request.headers?.['x-csrf-token'] === 'session-value', expected, `${method} ${url}`);
  }
  const request = new Xhr(); request.open('POST', '/media/folder'); request.setRequestHeader('X-CSRF-Token', 'existing'); request.send();
  assert.equal(request.headers['x-csrf-token'], 'existing');
}
console.log('Scoped media CSRF transport: OK');
