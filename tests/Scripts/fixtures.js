import { execFileSync } from 'node:child_process';
import { globSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import handlebars from 'handlebars';
import mjml2html from 'mjml';
import { components } from 'mjml-core';
import parse from 'mjml-parser-xml';
import nunjucks from 'nunjucks';

/**
 * Pattern of the paths of all fixtures.
 */
const FIXTURES = '{src,tests}/**/Fixtures/**/*.mjml';

/**
 * Pattern of the paths of files that are only included.
 */
const PARTIALS = '**/Fixtures/**/partials/**';

/**
 * Write what MJML makes of a fixture next to it.
 *
 * @param {string} fixture Path of the fixture.
 */
async function generate(fixture) {
    const mjml = readFileSync(fixture, 'utf8');

    if (fixture.endsWith('.invalid.mjml')) {
        return write(fixture, 'txt', await warnings(mjml));
    }

    if (fixture.endsWith('.parsed.mjml')) {
        return write(fixture, 'json', tree(mjml));
    }

    if (fixture.endsWith('.handlebars.mjml')) {
        return write(fixture, 'html', await email(fill(mjml, fixture), fixture));
    }

    if (fixture.endsWith('.jinja.mjml')) {
        return write(fixture, 'html', await email(fillWithJinja(fixture), fixture));
    }

    if (fixture.endsWith('.nunjucks.mjml')) {
        return write(fixture, 'html', await email(fillWithNunjucks(mjml, fixture), fixture));
    }

    if (fixture.endsWith('.twig.mjml')) {
        return write(fixture, 'html', await email(fillWithTwig(fixture), fixture));
    }

    return write(fixture, 'html', await email(mjml, fixture));
}

/**
 * Fill in a fixture written with Handlebars.
 *
 * @param {string} mjml Contents of the fixture.
 * @param {string} fixture Path of the fixture, with its data next to it.
 * @returns {string}
 */
function fill(mjml, fixture) {
    const data = readFileSync(fixture.replace(/mjml$/, 'json'), 'utf8');

    return handlebars.compile(mjml)(JSON.parse(data));
}

/**
 * Fill in a fixture written with Jinja.
 *
 * @param {string} fixture Path of the fixture, with its data next to it.
 * @returns {string}
 */
function fillWithJinja(fixture) {
    return execFileSync('python3', [resolve(import.meta.dirname, 'jinja.py'), fixture], { encoding: 'utf8' });
}

/**
 * Fill in a fixture written with Nunjucks.
 *
 * @param {string} mjml Contents of the fixture.
 * @param {string} fixture Path of the fixture, with its data next to it.
 * @returns {string}
 */
function fillWithNunjucks(mjml, fixture) {
    const data = readFileSync(fixture.replace(/mjml$/, 'json'), 'utf8');

    return new nunjucks.Environment().renderString(mjml, JSON.parse(data));
}

/**
 * Fill in a fixture written with Twig.
 *
 * @param {string} fixture Path of the fixture, with its data next to it.
 * @returns {string}
 */
function fillWithTwig(fixture) {
    return execFileSync('php', [resolve(import.meta.dirname, 'twig.php'), fixture], { encoding: 'utf8' });
}

/**
 * Write a file with the name of a fixture.
 *
 * @param {string} fixture Path of the fixture.
 * @param {string} extension Extension of the file.
 * @param {string} contents Contents of the file.
 */
function write(fixture, extension, contents) {
    const path = fixture.replace(/mjml$/, extension);

    writeFileSync(path, contents);
}

/**
 * Render an email.
 *
 * @param {string} mjml Contents of the fixture.
 * @param {string} fixture Path of the fixture.
 * @returns {Promise<string>}
 */
async function email(mjml, fixture) {
    randomize();

    const { html } = await mjml2html(mjml, {
        validationLevel: 'strict',
        filePath: fixture,
        ignoreIncludes: false,
        includePath: resolve(dirname(fixture), '..'),
    });

    return html;
}

/**
 * Make random numbers the same on every run.
 */
function randomize() {
    let seed = 1;

    // MJML gives every navbar and carousel a random ID, which would change their
    // files each time this script runs. We will replace the random numbers by a
    // fixed series instead, so only real changes to the output ever show up.
    Math.random = () => {
        seed = (seed * 16807) % 2147483647;

        return seed / 2147483647;
    };
}

/**
 * List the warnings about an email, one per line.
 *
 * @param {string} mjml Contents of the fixture.
 * @returns {Promise<string>}
 */
async function warnings(mjml) {
    const { errors } = await mjml2html(mjml);

    return errors
        .map(({ line, tagName, message }) => `Line ${line} (${tagName}) — ${message}\n`)
        .join('');
}

/**
 * Describe the tags of an email as JSON.
 *
 * @param {string} mjml Contents of the fixture.
 * @returns {string}
 */
function tree(mjml) {
    const root = parse(mjml, { components, convertBooleans: false });
    const json = JSON.stringify(describe(root), null, 4);

    return `${json}\n`;
}

/**
 * Describe a tag and those inside it.
 *
 * @param {object} tag Tag as MJML describes it.
 * @returns {object}
 */
function describe({ tagName, line, attributes, content = '', children = [] }) {
    return {
        tag: tagName,
        line,
        attributes,
        content,
        children: children.map((child) => describe(child)),
    };
}

for (const fixture of globSync(FIXTURES, { exclude: [PARTIALS] }).sort()) {
    try {
        await generate(fixture);

        console.log(fixture);
    } catch (error) {
        console.error(`${fixture}: ${error.message}`);

        process.exitCode = 1;
    }
}
