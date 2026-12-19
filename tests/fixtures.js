import { globSync, readFileSync, writeFileSync } from 'node:fs';
import mjml2html from 'mjml';

const fixtures = globSync('{src,tests}/**/Fixtures/**/*.mjml').sort();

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
