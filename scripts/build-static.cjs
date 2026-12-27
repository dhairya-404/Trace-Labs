// Only static content belongs in the public deployment output.
const fs = require('node:fs');
const path = require('node:path');
const source = path.resolve(__dirname, '../public');
const output = path.resolve(__dirname, '../dist');
fs.mkdirSync(output, { recursive: true });
// Refuse stale or unexpected entries, including any server-side files.
for (const relative of fs.readdirSync(output, { recursive: true })) {
  const previous = path.join(output, relative);
  const input = path.join(source, relative);
  const stat = fs.lstatSync(previous);
  if (stat.isSymbolicLink() || !fs.existsSync(input) ||
      !(relative.split(path.sep)[0] === 'assets' || /^(robots\.txt|sitemap\.xml|favicon\.(svg|png|ico))$/.test(relative)) ||
      (!stat.isDirectory() && !isAsset(previous))) {
    throw new Error('Unexpected file in dist. Use a clean build directory.');
  }
}
function isAsset(file) {
  return file === path.join(source, 'assets', 'timeline-preview.html') || file === path.join(output, 'assets', 'timeline-preview.html') || /\.(css|js|svg|png|ico|woff2?|txt|md|xml)$/i.test(file) || path.basename(file) === 'LICENSE';
}
for (const file of ['robots.txt', 'sitemap.xml', 'favicon.svg', 'favicon.ico', 'favicon.png']) {
  fs.copyFileSync(path.join(source, file), path.join(output, file));
}
fs.cpSync(path.join(source, 'assets'), path.join(output, 'assets'), {
  recursive: true,
  filter(file) {
    const stat = fs.lstatSync(file);
    if (stat.isSymbolicLink()) throw new Error('Unexpected symlink in assets');
    return stat.isDirectory() || isAsset(file);
  },
});
