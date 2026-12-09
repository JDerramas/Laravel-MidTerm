const fs = require('node:fs');
const assert = require('node:assert/strict');

const blade = fs.readFileSync('resources/views/merch.blade.php', 'utf8');

assert(blade.includes('removeHeroImageBackground(imageEl)'), 'Hero image background removal should be available.');
assert(blade.includes('enqueueIfBorderBackground'), 'Hero background removal should flood-fill from image edges.');
assert(blade.includes('nearestBorderDistance'), 'Hero background removal should preserve foreground colors unlike the border.');
assert(blade.includes('const heroImageCache = new Map()'), 'Processed hero images should be cached.');
assert(blade.includes('prepareHeroImage(img)'), 'Realtime hero slides should process their product images.');
assert(blade.includes('slides.forEach((slide) => prepareHeroImage'), 'Server-rendered hero slides should process their product images.');
assert(blade.includes('setInterval(() => updateUi(current + 1), 2000)'), 'Hero carousel must keep auto-sliding.');
assert(blade.includes('stage.addEventListener(\'pointerdown\''), 'Hero carousel must keep swipe interaction.');
assert(blade.includes('id="hero-carousel-dots"'), 'Hero carousel pagination must remain mounted.');

console.log('Hero transparency and carousel checks passed.');
