const fs = require('fs');
const path = require('path');

/** A tervező sablonja kikapcsolt AI-funkciókkal: a PHP-feltételekhez kötött részek nélkül. */
module.exports = () => fs.readFileSync(path.join(__dirname, '../templates/designer-page.php'), 'utf8')
  .replace(/<\?php if [^\n]*include [^\n]*\?>/g, '')
  .replace(/<\?php if [\s\S]*?endif; \?>/g, '')
  .replace(/<\?php[\s\S]*?\?>/g, '');
