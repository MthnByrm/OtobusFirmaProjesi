import fs from 'node:fs';
import vm from 'node:vm';
import assert from 'node:assert/strict';

// Uygulamanın gerçek istek fonksiyonunu sahte DOM ve ağ yanıtlarıyla sınar.
const source = fs.readFileSync(new URL('../public/assets/uygulama.js', import.meta.url), 'utf8')
  .replace('    istek(ayar.durum);', '    globalThis.testIstek = istek;');
const scenarios = [
  ['JSON olmayan cevap', async () => ({ json: async () => { throw new SyntaxError('Unexpected token'); } }), 'Sunucudan beklenen yanıt alınamadı. Lütfen tekrar deneyin.'],
  ['Ağ hatası', async () => { throw new TypeError('Failed to fetch'); }, 'Sunucuya ulaşılamadı. Bağlantınızı kontrol edip tekrar deneyin.'],
  ['İş kuralı hatası', async () => ({ ok: false, json: async () => ({ hata: 'Koltuk artık dolu.' }) }), 'Koltuk artık dolu.'],
  ['Boş JSON hata cevabı', async () => ({ ok: false, json: async () => null }), 'Koltuk bilgisi alınamadı.'],
  ['İptal edilen yanıt', async () => ({ json: async () => { const e = new Error('Cancelled'); e.name = 'AbortError'; throw e; } }), ''],
];
for (const [name, fetch, expected] of scenarios) {
  const error = { textContent: '' };
  const map = { dataset: { acik: '0' }, querySelectorAll: () => [], querySelector: s => s === '[data-koltuk-hata]' ? error : {} };
  const context = vm.createContext({ document: { querySelectorAll: () => [], querySelector: s => s === '[data-harita]' ? map : null }, fetch, AbortController, TypeError, setInterval() {} });
  vm.runInContext(source, context);
  await context.testIstek('/test', { method: 'POST' });
  assert.equal(error.textContent, expected);
  console.log('PASS: ' + name);
}
