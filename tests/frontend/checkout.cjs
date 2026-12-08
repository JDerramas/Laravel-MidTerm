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
console.log(`${files.length} rendered pages, ${count} inline scripts parsed; checkout message guards and saved-payment checks passed.`);
