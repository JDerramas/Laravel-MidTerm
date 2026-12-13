const fs = require('node:fs');
const vm = require('node:vm');
const assert = require('node:assert/strict');

const keepLines = (match, replacement) => replacement + '\n'.repeat((match.match(/\n/g) || []).length);

for (const filePath of [
  'resources/views/admin.blade.php',
  'resources/views/merch.blade.php',
  'resources/views/payment_sandbox.blade.php',
]) {
  const html = fs.readFileSync(filePath, 'utf8');
  const scriptRegex = /<script(?:\s+[^>]*)?>([\s\S]*?)<\/script>/gi;
  let match;
  let index = 0;

  while ((match = scriptRegex.exec(html)) !== null) {
    index += 1;
    const lineOffset = html.slice(0, match.index).split('\n').length - 1;
    const sanitized = match[1]
      .replace(/@php[\s\S]*?@endphp/g, (s) => keepLines(s, ''))
      .replace(/@json\((?:[^()]*|\([^()]*\))*\)/g, (s) => keepLines(s, '[]'))
      .replace(/\{\{[\s\S]*?\}\}/g, (s) => keepLines(s, '0'))
      .replace(/\{!![\s\S]*?!!\}/g, (s) => keepLines(s, '[]'))
      .replace(/@if[\s\S]*?@endif/g, (s) => keepLines(s, ''));

    new vm.Script(sanitized, { filename: `${filePath}#script-${index}`, lineOffset });
  }
}

const adminHtml = fs.readFileSync('resources/views/admin.blade.php', 'utf8');
const merchHtml = fs.readFileSync('resources/views/merch.blade.php', 'utf8');
const uiCss = fs.readFileSync('public/css/ics-ui.css', 'utf8');

assert(uiCss.includes('#admin-desktop-sidebar .admin-nav-btn > span:last-child'), 'Sidebar badge selector must target direct child badge only.');
assert(adminHtml.includes('id="admin-tab-btn-about"'), 'Admin sidebar must include About System tab.');
assert(adminHtml.includes('id="admin-sec-about"'), 'Admin view must include About System section.');
assert(adminHtml.includes('id="visitor-odometer-digits"'), 'Admin About System must include Visitor Counter odometer.');
assert(!adminHtml.includes('Approximate location. The lookup sends the IP to a geolocation service.'), 'Admin view must not include IP geolocation disclaimer text.');
assert(merchHtml.includes('id="storefront-about-footer"'), 'Storefront homepage must include About System footer.');
assert(merchHtml.includes('id="store-visitor-odometer"'), 'Storefront homepage footer must include Visitor Counter odometer.');

console.log('Blade inline script and layout checks passed.');
