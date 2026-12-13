const fs = require('node:fs');
const vm = require('node:vm');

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

console.log('Blade inline script syntax checks passed.');
