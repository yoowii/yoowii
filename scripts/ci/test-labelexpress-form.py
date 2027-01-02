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
fields = ''.join(f'<input name="quote[{name}]">' for name in ['width', 'height', 'quantity', 'material', 'printing_type', 'shape', 'corner', 'extended', 'designs'])
test = '''<script>
window.addEventListener('error', event => { document.getElementById('result').textContent = 'ERROR ' + event.message; });
window.addEventListener('DOMContentLoaded', async () => {
 try {
  const fail = text => { throw new Error(text); };
  const wait = ms => new Promise(resolve => setTimeout(resolve, ms));
  if (document.querySelector('#file-quantity-2').disabled || document.querySelector('#application-method-auto').disabled || document.querySelector('#carton').disabled) fail('basic options disabled');
  if (document.querySelector('#type-advanced').getAttribute('aria-disabled') === 'true') fail('advanced tab disabled');
  if (document.querySelector('#cost').min !== '1') fail('wrong minimum quantity');
  if (!document.querySelector('#material_type option[value=CL_PPKS24]')) fail('24 h material missing');
  let state = null; document.addEventListener('yoowii:configuration-update', e => { state = e.detail; });
  const requests = []; window.fetch = (url, opts) => new Promise(resolve => { requests.push({ data: new FormData(document.querySelector('[data-label-quote-form]')), resolve }); });
  const input = (selector, value) => { const el = document.querySelector(selector); el.value = value; el.dispatchEvent(new Event('input', {bubbles:true})); };
  input('#width', '30'); input('#height', '30'); input('#cost', '12000');
  await wait(600);
  if (requests.length !== 1 || requests[0].data.get('quote[width]') !== '30' || requests[0].data.get('quote[quantity]') !== '12000' || !state || state.context !== 'ctx') fail('first request or summary');
  input('#cost', '500');
  if (document.querySelector('[data-label-quote]').textContent) fail('stale quote not cleared');
  await wait(600);
  if (requests.length !== 2 || requests[1].data.get('quote[quantity]') !== '500') fail('second request');
  const answer = quantity => ({ok:true, json:async () => ({selected_quantity:quantity, quote_html:'<div class="yoowii-print-quote"><div>devis '+quantity+'</div><form method="post" action="/panier"><input name="_token" value="test-csrf"><button>Ajouter au panier</button></form></div>', offers:[{quantity,total:6042},{quantity:1000,total:10000}]})});
  requests[1].resolve(answer(500)); await wait(10);
  requests[0].resolve(answer(12000)); await wait(10);
  if (!document.querySelector('[data-label-quote]').textContent.includes('500') || document.querySelector('[data-label-quote]').textContent.includes('12000')) fail('out of order response');
  if (!document.querySelector('[data-label-offers]').textContent.includes('Tarifs avantageux')) fail('missing offers');
  if (document.querySelector('[data-label-cart] form input[name="_token"]')?.value !== 'test-csrf') fail('cart or csrf token missing');
  const vendor = document.querySelector('.yoowii-label-vendor').getBoundingClientRect();
  const price = document.querySelector('[data-label-quote]').getBoundingClientRect();
  const offers = document.querySelector('[data-label-offers]').getBoundingClientRect();
  const cart = document.querySelector('[data-label-cart]').getBoundingClientRect();
  if (vendor.bottom > price.top || price.bottom > offers.top || offers.bottom > cart.top) fail('wrong visual order: ' + [vendor.bottom, price.top, price.bottom, offers.top, offers.bottom, cart.top].join(','));
  input('#cost', '0'); await wait(600);
  if (requests.length !== 2 || document.querySelector('[data-label-quote]').textContent || document.querySelector('[data-label-cart] form')) fail('invalid quantity was quoted');
  input('#cost', '500');
  document.querySelector('#application-method-auto').click();
  await wait(600);
  let basic = JSON.parse(requests.at(-1).data.get('quote[extended]'));
  if (basic.mode !== 'basic' || basic.application !== 'auto' || basic.packaging !== 'thimble' || basic.core_diameter !== 76) fail('basic automatic application not transmitted');
  requests.at(-1).resolve(answer(500)); await wait(10);
  document.querySelector('#application-method-manual').click();
  document.querySelector('#carton').click();
  document.querySelector('#carton_count').value = '50';
  document.querySelector('#carton_count').dispatchEvent(new Event('change', {bubbles:true}));
  await wait(600);
  basic = JSON.parse(requests.at(-1).data.get('quote[extended]'));
  if (basic.mode !== 'basic' || basic.application !== 'manual' || basic.packaging !== 'carton' || basic.carton_count !== 50) fail('basic dispenser not transmitted');
  requests.at(-1).resolve(answer(500)); await wait(10);
  input('#width', '120');
  if (!document.querySelector('#thimble').checked || document.querySelector('#carton').checked) fail('oversized dispenser not reset on input');
  input('#width', '30');
  if (document.querySelector('#carton').classList.contains('disabled')) fail('dispenser not restored on input');
  for (const [tab, expected] of [['type-advanced', 'advanced'], ['type-special', 'premium'], ['type-sheets', 'sheets']]) {
   const before = requests.length;
   document.getElementById(tab).click();
   await wait(600);
   if (requests.length !== before + 1) fail('no quote for ' + expected + ': ' + document.querySelector('[data-label-message]').textContent);
   const payload = JSON.parse(requests.at(-1).data.get('quote[extended]'));
   if (payload.mode !== expected || payload.special_foil !== 'none') fail('incorrect configuration for ' + expected);
   if (document.querySelector('#file-quantity-2').disabled || document.querySelector('#treatment-foil-3d').disabled) fail('motifs or foil disabled for ' + expected);
   if (expected === 'premium' && !document.querySelector('#material_type option[value=WS_HOLO]')) fail('holographic material missing');
   if (expected === 'sheets' && (payload.sheet_size !== '1' || payload.application !== null)) fail('incorrect A6 configuration');
   if (expected === 'sheets') {
    requests.at(-1).resolve({ok:true,json:async()=>({selected_quantity:500,quote_html:'<div class="yoowii-print-quote"><form><button>Ajouter</button></form></div>',sheet_details:{labels_per_sheet:15,sheet_count:34},offers:[]})});
   } else { requests.at(-1).resolve(answer(500)); }
   await wait(10);
   if (expected === 'sheets' && (document.querySelector('#sheet-label-count').textContent !== '15' || document.querySelector('#sheet-count').textContent !== '34')) fail('sheet details missing');
   if (expected === 'advanced') {
    const prior = requests.length;
    document.querySelector('#treatment-lamination').click();
    document.querySelector('#perforation-yes').click();
    await wait(600);
    if (requests.length !== prior + 1) fail('no quote for advanced finishing');
    const selected = JSON.parse(requests.at(-1).data.get('quote[extended]'));
    if (selected.treatment !== 'lamination' || selected.lamination_type !== 'matt-foil' || selected.perforation !== 'yes') fail('advanced finishing not transmitted');
    requests.at(-1).resolve(answer(500)); await wait(10);
   }
  }
  document.getElementById('type-primary').click();
  document.getElementById('file-quantity-2').click();
  await wait(600);
  let designs = JSON.parse(requests.at(-1).data.get('quote[designs]'));
  if (designs.length !== 2 || designs[0].name !== 'Motif 1' || designs[0].quantity !== 250 || designs[1].quantity !== 250) fail('two motifs must be split evenly');
  requests.at(-1).resolve(answer(500)); await wait(10);
  if (!document.querySelector('[data-label-cart] form')) fail('balanced allocation cart missing');
  document.querySelector('#file-list .file-item:first-child button[data-step="10"]').click();
  await wait(600);
  if (!document.querySelector('#file-alloc-status').textContent.includes('dépassé de 10')) fail('over-allocation status missing');
  designs = JSON.parse(requests.at(-1).data.get('quote[designs]'));
  if (designs.some(item => item.quantity !== null)) fail('over-allocation must use a price preview');
  requests.at(-1).resolve({ok:true,json:async()=>({selected_quantity:500,ready:false,quote_html:'<div class="yoowii-print-quote">preview</div>',offers:[]})}); await wait(10);
  if (document.querySelector('[data-label-cart] form')) fail('over-allocation cannot be added to cart');
  document.querySelector('#file-list .file-item:first-child input[name^="count"]').value = '230';
  document.querySelector('#file-list .file-item:first-child input[name^="count"]').dispatchEvent(new Event('input',{bubbles:true}));
  if (!document.querySelector('#file-alloc-status').textContent.includes('non attribuée : 20')) fail('under-allocation status missing');
  document.getElementById('file-alloc-split').click();
  await wait(600);
  designs = JSON.parse(requests.at(-1).data.get('quote[designs]'));
  if (designs[0].quantity !== 250 || designs[1].quantity !== 250) fail('uniform redistribution');
  document.getElementById('file-quantity-more').click();
  document.getElementById('theme-count').value = '3';
  document.getElementById('theme-count').dispatchEvent(new Event('change', {bubbles:true}));
  await wait(600);
  designs = JSON.parse(requests.at(-1).data.get('quote[designs]'));
  if (designs.map(item => item.quantity).join(',') !== '167,167,166') fail('three motif distribution');
  requests.at(-1).resolve(answer(500)); await wait(10);
  if (!document.querySelector('[data-label-cart] form')) fail('three motif cart missing');
  document.getElementById('type-advanced').click();
  document.getElementById('treatment-foil-3d').click();
  await wait(600);
  const foil = JSON.parse(requests.at(-1).data.get('quote[extended]'));
  if (foil.special_foil !== 'foil-3d' || foil.foil_color !== 'gold-foil-3d') fail('foil colour missing');
  document.getElementById('result').textContent = 'PASS';
 } catch (error) { document.getElementById('result').textContent = 'FAIL ' + error.message; }
});
</script>'''
styles = ''.join('<link rel="stylesheet" href="' + html.escape((assets / name).as_uri()) + '">' for name in ['supplier.css', 'yoowii.css'])
page = '<!doctype html><html><head>' + styles + '</head><body><pre id="result">PENDING</pre><div data-label-express data-label-context="ctx"><div class="yoowii-label-vendor">' + markup + '</div><section class="yoowii-label-pricing"><p data-label-message></p><div data-label-quote></div><div data-label-offers></div><div data-label-cart></div></section></div><form data-label-quote-form action="/quote">' + fields + '</form>' + ''.join('<script defer src="' + html.escape((assets / name).as_uri()) + '"></script>' for name in scripts) + test + '</body></html>'
with tempfile.TemporaryDirectory() as temp:
    fixture = Path(temp) / 'fixture.html'
    fixture.write_text(page)
    result = subprocess.run([os.environ.get('CHROME_BIN', 'google-chrome'), '--headless=new', '--no-sandbox', '--disable-gpu', '--disable-dev-shm-usage', '--allow-file-access-from-files', '--window-size=1280,900', '--virtual-time-budget=12000', '--dump-dom', fixture.as_uri()], capture_output=True, text=True, timeout=30, check=True)
    if '<pre id="result">PASS</pre>' not in result.stdout:
        start = result.stdout.find('<pre id="result">')
        raise SystemExit('Label Express browser test failed: ' + result.stdout[start:start + 350])
    print('PASS: Label Express form displays calculator, price, offers and cart in order and rejects stale responses')
