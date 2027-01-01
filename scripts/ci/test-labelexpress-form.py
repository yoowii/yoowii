#!/usr/bin/env python3
"""Exercise the reused supplier form and its Symfony adapter in Chromium."""
from pathlib import Path
import subprocess
import tempfile
import os
import html

root = Path(__file__).resolve().parents[2]
assets = root / 'public/yoowii/labelexpress'
markup = (root / 'templates/shop/product/show/_labelexpress_supplier_form.html.twig').read_text()
scripts = ['label-calculator-application.min.js', 'label-fields.min.js', 'label-file-list.min.js', 'label-calculator.min.js', 'label-calculator-24h.min.js', 'supplier-config.js', 'yoowii-adapter.js']
fields = ''.join(f'<input name="quote[{name}]">' for name in ['width', 'height', 'quantity', 'material', 'printing_type', 'shape', 'corner'])
test = '''<script>
window.addEventListener('error', event => { document.getElementById('result').textContent = 'ERROR ' + event.message; });
window.addEventListener('DOMContentLoaded', () => {
 try {
  const button = document.querySelector('[data-label-calculate]');
  const fail = text => { throw new Error(text); };
  if (button.disabled) fail('initialisation: ' + document.querySelector('[data-label-message]').textContent);
  if (!document.querySelector('#file-quantity-2').disabled || !document.querySelector('#application-method-auto').disabled || !document.querySelector('#carton').disabled) fail('unsupported options enabled');
  if (document.querySelector('#type-advanced').getAttribute('aria-disabled') !== 'true') fail('advanced tab enabled');
  document.querySelector('#width').value = '30'; document.querySelector('#height').value = '30'; document.querySelector('#cost').value = '12000';
  document.querySelector('#cost').dispatchEvent(new Event('input', {bubbles:true}));
  let submitted = false;
  const form = document.querySelector('[data-label-quote-form]');
  form.addEventListener('submit', event => { event.preventDefault(); submitted = true; });
  button.click();
  const data = new FormData(form);
  if (!submitted || data.get('quote[width]') !== '30' || data.get('quote[quantity]') !== '12000' || data.get('quote[material]') !== 'CL_PPKS' || data.get('quote[shape]') !== 'CL_KWADRAT_PROSTOKAT') fail('wrong quote payload: ' + document.querySelector('[data-label-message]').textContent);
  document.getElementById('result').textContent = 'PASS';
 } catch (error) { document.getElementById('result').textContent = 'FAIL ' + error.message; }
});
</script>'''
page = '<!doctype html><html><body><pre id="result">PENDING</pre><div data-label-express><div class="yoowii-label-vendor">' + markup + '</div><aside><ul data-label-summary></ul><p data-label-message></p><button data-label-calculate disabled>Calculer</button></aside></div><form data-label-quote-form>' + fields + '</form>' + ''.join('<script defer src="' + html.escape((assets / name).as_uri()) + '"></script>' for name in scripts) + test + '</body></html>'
with tempfile.TemporaryDirectory() as temp:
    fixture = Path(temp) / 'fixture.html'
    fixture.write_text(page)
    result = subprocess.run([os.environ.get('CHROME_BIN', 'google-chrome'), '--headless=new', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage', '--allow-file-access-from-files', '--dump-dom', fixture.as_uri()], capture_output=True, text=True, timeout=30, check=True)
    if '<pre id="result">PASS</pre>' not in result.stdout:
        start = result.stdout.find('<pre id="result">')
        raise SystemExit('Label Express browser test failed: ' + result.stdout[start:start + 350])
    print('PASS: Label Express form initializes and submits the supported configuration')
