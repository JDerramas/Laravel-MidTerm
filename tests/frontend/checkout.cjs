const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');
const files = ['scratch/local-storefront.html', 'scratch/verified-storefront.html', 'scratch/verified-admin.html', 'scratch/verified-payment.html'].filter(fs.existsSync);
let count = 0;
for (const file of files) {
  for (const match of fs.readFileSync(file, 'utf8').matchAll(/<script\b([^>]*)>([\s\S]*?)<\/script>/gi)) {
    if (/\bsrc=/.test(match[1]) || !match[2].trim()) continue;
    new vm.Script(match[2], {filename: file});
    count++;
  }
}
assert(files.length, 'Render the views before running this check.');
const html = fs.readFileSync(files.find(file => file === 'scratch/verified-storefront.html') || files.find(file => file.includes('storefront')), 'utf8');
const main = [...html.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi)].map(match => match[1]).find(script => script.includes('class IcsMerchApp'));
const classSource = main.slice(main.indexOf('class IcsMerchApp'), main.indexOf('window.icsApp = new IcsMerchApp()'));
const events = {};
const storage = new Map();
const context = vm.createContext({window: {location: {origin: 'http://127.0.0.1:8000'}, addEventListener: (name, handler) => {events[name] = handler;}}, document: {getElementById: () => null}, localStorage: {getItem: key => storage.get(key), setItem: (key, value) => storage.set(key, value), removeItem: key => storage.delete(key)}, console});
vm.runInContext(classSource + '\nthis.TestApp = IcsMerchApp;', context);
const app = Object.create(context.TestApp.prototype);
app.sandboxToken = 'current-token';
app.currentUser = {student_id: 'TEST-ICS-26'};
let refreshes = 0;
app.pollSandboxPaymentStatus = () => {refreshes++;};
app.setupPaymentCrossWindowListeners();
events.message({origin: 'https://example.test', data: {type: 'ICS_PAYMENT_SUCCESS', token: 'current-token'}});
events.message({origin: 'http://127.0.0.1:8000', data: {type: 'ICS_PAYMENT_SUCCESS'}});
events.message({origin: 'http://127.0.0.1:8000', data: {type: 'ICS_PAYMENT_SUCCESS', token: 'wrong-token'}});
assert.equal(refreshes, 0, 'Untrusted messages cannot trigger confirmation.');
events.message({origin: 'http://127.0.0.1:8000', data: {type: 'ICS_PAYMENT_SUCCESS', token: 'current-token'}});
assert.equal(refreshes, 1, 'The matching message requests server verification.');
assert.notEqual(app.isRealtimePaymentVerified, true, 'A message cannot declare the payment verified.');
app.handleVerifiedSandboxPayment({token: 'wrong-token', student_id: 'TEST-ICS-26', status: 'paid'});
app.handleVerifiedSandboxPayment({token: 'current-token', student_id: 'OTHER', status: 'paid'});
assert.notEqual(app.isRealtimePaymentVerified, true, 'Other accounts and tokens cannot confirm checkout.');
app.selectedPaymentMethod = 'GCash Online';
app.cart = [{productId: 'TEST-POLO', size: 'M', quantity: 1}];
app.saveCartToStorage = () => {};
app.saveCheckoutProgress();
app.sandboxToken = null;
assert.equal(app.restoreSavedCheckoutProgressIfAny(), true, 'An unfinished payment can be resumed.');
assert.equal(app.sandboxToken, 'current-token');
assert.equal(app.isRealtimePaymentVerified, false, 'Resuming a pending payment does not mark it verified.');
app.currentUser = {student_id: 'OTHER'};
assert.equal(app.restoreSavedCheckoutProgressIfAny(), false, 'Payment drafts never transfer to another signed-in account.');

const nodes = new Map();
for (const id of ['checkout-modal', 'payment-ready-reference', 'receipt-upload-preview-img']) {
  nodes.set(id, {classList: {add() {}, remove() {}, toggle() {}}, removeAttribute() {}});
}
Object.assign(context.document, {
  currentScript: {src: 'http://127.0.0.1:8000/js/ics-receipt.js'},
  getElementById: id => nodes.get(id),
  querySelector: () => null,
  querySelectorAll: () => [],
  createElement: () => ({
    getContext: () => ({fillRect() {}, drawImage() {}}),
    toDataURL: () => 'data:image/jpeg;base64,dGVzdA=='
  })
});
context.URL = class extends URL {
  static createObjectURL() {return 'blob:mock-receipt';}
  static revokeObjectURL() {}
};
vm.runInContext(fs.readFileSync('public/js/ics-receipt.js', 'utf8'), context);
const receipts = context.window.icsReceipt;
const paid = {
  token: 'current-token', student_id: 'TEST-ICS-26', status: 'paid',
  method: 'Debit/Credit Card', provider: 'paymongo', reference_number: 'pay_mock', is_test: true
};
for (const [session, label, reference] of [
  [{...paid, method: 'GCash Online', wallet_reference: '01234567890'}, 'GCash Ref', '01234567890'],
  [{...paid, method: 'Maya Online', wallet_reference: 'MAYA-001'}, 'Maya Ref', 'MAYA-001'],
  [paid, 'PayMongo Payment ID', 'pay_mock'],
  [{...paid, provider: 'sandbox', reference_number: 'TEST-MOCK'}, 'Demo Reference', 'TEST-MOCK']
]) {
  assert.deepEqual(Array.from(receipts.reference(receipts.fromSession(session))), [label, reference]);
}

async function checkReceiptAndRestore() {
  app.currentUser = {student_id: 'TEST-ICS-26'};
  app.closeCartDrawer = () => {};
  app.syncStudentIdentityToForms = () => {};
  const toasts = [];
  app.showToast = (message, type) => toasts.push(type);
  app.selectedPaymentMethod = 'Maya Online';
  context.Image = class {
    naturalWidth = 500;
    naturalHeight = 1000;
    async decode() {}
  };
  const upload = {target: {files: [{name: 'receipt.png', type: 'image/png'}], value: 'receipt.png'}};
  await app.handleReceiptFileSelect(upload);
  const proof = app.receiptBase64;
  assert(proof);
  assert.equal(nodes.get('receipt-upload-preview-img').src, proof);

  context.Image.prototype.decode = async () => {throw new Error('Corrupt image');};
  await app.handleReceiptFileSelect(upload);
  assert.equal(app.receiptBase64, proof, 'A failed replacement keeps the previous receipt.');
  assert.equal(toasts.at(-1), 'error');

  app.restoreCheckoutMethod('Debit/Credit Card');
  assert.equal(app.receiptBase64, null, 'A wallet screenshot cannot carry over to a card payment.');
  app.sandboxToken = paid.token;
  app.saveCheckoutProgress();
  let statusChecks = 0;
  context.fetch = async url => {
    assert(url.endsWith('/current-token/status'));
    statusChecks++;
    return {ok: true, json: async () => ({session: paid})};
  };
  await app.openCheckoutModal();
  assert.equal(statusChecks, 1);
  assert.equal(app.isRealtimePaymentVerified, true, 'Reopening checkout restores the confirmed server session.');
  assert.equal(app.confirmedPayment.payment_status, 'Test Payment');
  assert.equal(nodes.get('payment-ready-reference').textContent, 'PayMongo Payment ID: pay_mock');
}

checkReceiptAndRestore().then(() => {
  console.log(`${files.length} rendered pages, ${count} inline scripts parsed. Checkout and receipt checks passed.`);
}).catch(error => {
  console.error(error);
  process.exitCode = 1;
});
