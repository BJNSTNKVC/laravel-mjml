import { globSync, readFileSync, writeFileSync } from 'node:fs';
import mjml2html from 'mjml';

const isInvalid = (fixture) => fixture.endsWith('.invalid.mjml');
const files = globSync('{src,tests}/**/Fixtures/**/*.mjml').sort();
const fixtures = files.filter((fixture) => !isInvalid(fixture));
const invalid = files.filter(isInvalid);

for (const fixture of fixtures) {
    let seed = 1;

    // MJML gives navbars and carousels random IDs, which would change the files on every run.
    Math.random = () => (seed = (seed * 16807) % 2147483647) / 2147483647;

    try {
        const { html } = await mjml2html(readFileSync(fixture, 'utf8'), { validationLevel: 'strict' });

        writeFileSync(fixture.replace(/\.mjml$/, '.html'), html);
        console.log(fixture);
    } catch (error) {
        console.error(`${fixture}: ${error.message}`);
        process.exitCode = 1;
    }
}

for (const fixture of invalid) {
    const { errors } = await mjml2html(readFileSync(fixture, 'utf8'));
    const lines = errors.map(({ line, tagName, message }) => `Line ${line} (${tagName}) — ${message}\n`);

    writeFileSync(fixture.replace(/\.mjml$/, '.txt'), lines.join(''));
    console.log(fixture);
}
