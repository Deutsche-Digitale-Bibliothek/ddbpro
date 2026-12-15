const fs = require('node:fs');
const { createFont, woff2 } = require('fonteditor-core');
const metadata = require('@fortawesome/fontawesome-free/metadata/icon-families.json');
const license = require.resolve('@fortawesome/fontawesome-free/LICENSE.txt');
const ready = woff2.init();

// Keep the same glyphs in the fonts and the corresponding CSS classes.
module.exports = async function (source) {
    const { icons } = this.getOptions();
    const subset = icons.flatMap(name => {
        const icon = metadata[name];
        if (!icon) {
            throw new Error(`Unknown Font Awesome icon: ${name}`);
        }
        // Include legacy code points used by pseudo-elements, e.g. U+F069.
        const codes = [icon.unicode, ...(icon.aliases?.unicodes?.primary ?? [])];
        return codes.map(code => parseInt(code, 16));
    });

    await ready;
    const font = createFont(source, { type: 'woff2', subset, hinting: true });

    // The original family name is reserved under the SIL Open Font License.
    const names = font.data.name;
    const family = this.resourcePath.includes('fa-brands-') ? 'DDBpro Brands' : 'DDBpro Icons';
    const fullName = family + ' ' + names.fontSubFamily;
    Object.assign(names, {
        fontFamily: family,
        preferredFamily: family,
        fullName,
        uniqueSubFamily: fullName,
        postScriptName: fullName.replaceAll(' ', ''),
    });
    this.emitFile('fonts/font-awesome-LICENSE.txt', fs.readFileSync(license));
    return font.write({ type: 'woff2', hinting: true });
};

module.exports.raw = true;
