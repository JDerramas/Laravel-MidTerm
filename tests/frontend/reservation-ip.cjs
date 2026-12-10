const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const assert = require('node:assert/strict');

const blade = fs.readFileSync(path.join(__dirname, '../../resources/views/admin.blade.php'), 'utf8');
const start = blade.indexOf('      escapeHtml(str) {');
const end = blade.indexOf('      formatReservationDate(dateStr) {', start);
assert(start >= 0 && end > start, 'Admin IP methods must be available to test.');
const methods = blade.slice(start, end).replace(/\{\{ route\('api\.admin\.ip_location'\) \}\}/g, '/api/admin/ip-location');
const auditStart = blade.indexOf('      renderActivityLogsTable() {');
const auditEnd = blade.indexOf('      setActivityLogsPage(page) {', auditStart);
assert(auditStart >= 0 && auditEnd > auditStart);
const auditMethod = blade.slice(auditStart, auditEnd);
const tbody = { rows: [], html: '', set innerHTML(value) { this.html = value; this.rows = []; }, get innerHTML() { return this.html; }, appendChild(row) { this.rows.push(row); } };
let mounted = [];
let fetchHandler;
const requests = [];
const context = vm.createContext({
  URL,
  window: { location: { origin: 'https://shop.example.test' } },
  document: {
    getElementById: id => id === 'activity-logs-tbody' ? tbody : null,
    createElement: () => ({ setAttribute() {} }),
    querySelectorAll: selector => {
    assert.equal(selector, '.buyer-ip-block');
    return mounted;
  } },
  fetch: (url, options) => {
    requests.push({ url, options });
    return fetchHandler(url, options);
  }
});
vm.runInContext(`class TestApp { ${methods} ${auditMethod} }\nthis.TestApp = TestApp;`, context);
const app = new context.TestApp();

function block(ip) {
  const button = { dataset: { ip }, disabled: false, textContent: 'Fetch location' };
  const result = { textContent: '' };
  return {
    dataset: { ip }, button, result,
    querySelector: selector => selector === '.buyer-location-result' ? result : button
  };
}
function response(body, ok = true) {
  return { ok, json: async () => body };
}

(async () => {
  const empty = app.renderBuyerIpBlock({ id: 1, ip_address: null });
  assert(empty.includes('data-ip="" hidden>'), 'Rows without a public IP hide the IP block.');
  assert(!empty.includes('Not captured'));
  assert(!empty.includes('<button'), 'Legacy orders cannot trigger an empty-IP request.');
  const markup = app.renderBuyerIpBlock({ id: 1, ip_address: '<script>&"' }, '<b>Request IP</b>');
  assert(markup.includes('&lt;script&gt;&amp;&quot;'));
  assert(markup.includes('&lt;b&gt;Request IP&lt;/b&gt;'));
  assert(!markup.includes('<script>'));

  app.activityLogs = [
    { id: 1, ip_address: '8.8.8.8', action: 'CREATE', activity: '<script>unsafe</script>' },
    { id: 2, ip_address: '1.1.1.1', action: 'CLAIM' }
  ];
  app.actLogsCurrentPage = 1;
  app.actLogsSearchQuery = '8.8.8.8';
  app.renderActivityLogsTable();
  assert.equal(tbody.rows.length, 1, 'Audit logs can be filtered by request IP.');
  assert(tbody.rows[0].innerHTML.includes('Request IP'));
  assert(tbody.rows[0].innerHTML.includes('&lt;script&gt;unsafe&lt;/script&gt;'));
  app.actLogsSearchQuery = '<img src=x>';
  app.renderActivityLogsTable();
  assert(tbody.innerHTML.includes('colspan="6"'));
  assert(tbody.innerHTML.includes('&lt;img src=x&gt;'));

  const first = block('8.8.8.8');
  const otherIp = block('1.1.1.1');
  mounted = [first, otherIp];
  let resolveLookup;
  fetchHandler = () => new Promise(resolve => { resolveLookup = resolve; });
  const pending = app.fetchBuyerLocation(1, first.button);
  assert.equal(requests.length, 1);
  assert.equal(requests[0].url.pathname, '/api/admin/ip-location');
  assert.equal(requests[0].url.searchParams.get('ip'), '8.8.8.8');
  assert.equal(requests[0].options.credentials, 'same-origin');
  assert.equal(first.button.disabled, true);
  assert.equal(otherIp.button.disabled, false);
  assert(app.renderBuyerIpBlock({ id: 1, ip_address: '8.8.8.8' }).includes('Fetching'), 'Live rerenders retain pending lookup state.');
  await app.fetchBuyerLocation(1, first.button);
  assert.equal(requests.length, 1, 'Repeated clicks cannot start concurrent requests for one IP.');

  const replacement = block('8.8.8.8');
  const sameIpElsewhere = block('8.8.8.8');
  mounted = [replacement, sameIpElsewhere, otherIp];
  resolveLookup(response({ success: true, location: {
    city: '<img src=x onerror=alert(1)>', region: 'Test Region', country: 'Test Country',
    timezone: 'Test/Zone', latitude: 1, longitude: 2
  } }));
  await pending;
  for (const item of [replacement, sameIpElsewhere]) {
    assert.equal(item.button.disabled, false);
    assert.equal(item.button.textContent, 'Fetch location');
    assert(item.result.textContent.includes('Test Country'), 'Completion updates currently mounted matching blocks.');
  }
  assert.equal(otherIp.result.textContent, '', 'Location cannot leak into a different IP block.');
  const cached = app.renderBuyerIpBlock({ id: 2, ip_address: '8.8.8.8' });
  assert(cached.includes('Test Country'), 'Completed results survive report/filter rerenders.');
  assert(cached.includes('&lt;img src=x onerror=alert(1)&gt;'), 'Provider text is escaped when re-rendered as HTML.');
  assert(!cached.includes('<img'));

  fetchHandler = async () => response({ success: false, message: 'Lookup unavailable' }, false);
  await app.fetchBuyerLocation(1, replacement.button);
  assert.equal(replacement.button.disabled, false);
  assert.equal(replacement.result.textContent, 'Lookup unavailable');
  fetchHandler = async () => { throw new Error('Network unavailable'); };
  await app.fetchBuyerLocation(1, replacement.button);
  assert.equal(replacement.button.disabled, false);
  assert.equal(replacement.button.textContent, 'Fetch location');
  assert.equal(replacement.result.textContent, 'Network unavailable');
  const beforeEmpty = requests.length;
  await app.fetchBuyerLocation(3, block('').button);
  assert.equal(requests.length, beforeEmpty);
  console.log('Admin IP UI checks passed: cached/pending rerenders, replaced nodes, shared IP updates, duplicate clicks, failures, audit IP filtering, and escaping.');
})().catch(error => {
  console.error(error);
  process.exitCode = 1;
});
