const fs = require('node:fs');
const assert = require('node:assert/strict');

const blade = fs.readFileSync('resources/views/admin.blade.php', 'utf8');
const imageFrame = blade.match(/<div class="([^"]+)"\s*>\s*<img id="top-seller-image"/);

assert(imageFrame, 'Top seller image frame should remain mounted.');
assert(imageFrame[1].includes('bg-transparent'), 'Top seller image frame must be transparent.');
assert(!imageFrame[1].includes('bg-white/'), 'Top seller image frame must not restore a white background.');
assert(!imageFrame[1].includes('border-white/10'), 'Top seller image frame must not restore the gray border.');
assert(blade.includes('#top-seller-image.is-changing'), 'Top seller image transition class must remain available.');
assert(blade.includes('prefers-reduced-motion: reduce'), 'Top seller animation must respect reduced motion.');
assert(blade.includes('setInterval(() => this.changeTopSellerSlide(1), 6000)'), 'Top seller carousel must keep auto-sliding.');
assert(blade.includes('onclick="icsApp.changeTopSellerSlide(-1)"'), 'Top seller carousel must keep previous navigation.');
assert(blade.includes('onclick="icsApp.changeTopSellerSlide(1)"'), 'Top seller carousel must keep next navigation.');

console.log('Top seller transparency and carousel checks passed.');
