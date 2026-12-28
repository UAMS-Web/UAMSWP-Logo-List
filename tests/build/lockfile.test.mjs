// package.json pins glob-parent through `resolutions`. gulp 5 resolves glob-parent 6 through glob-stream,
// outside that pin, so the lockfile check is the advisory boundary: no glob-parent below 5.1.2.

import assert from 'node:assert/strict'
import { readFileSync } from 'node:fs'
import { createRequire } from 'node:module'
import { join } from 'node:path'
import { test } from 'node:test'

import { root } from './helpers.mjs'

const require = createRequire(import.meta.url)
const semver = require(require.resolve('semver', { paths: [root] }))

const manifest = JSON.parse(readFileSync(join(root, 'package.json'), 'utf8'))
const lock = JSON.parse(readFileSync(join(root, 'package-lock.json'), 'utf8'))

test('package.json pins glob-parent to ~5.1.2', () => {
    assert.equal(manifest.resolutions['glob-parent'], '~5.1.2')
})

test('every glob-parent the lockfile resolves is at or above the fixed 5.1.2', () => {
    const versions = []

    if (lock.packages) {
        for (const [path, entry] of Object.entries(lock.packages)) {
            if (path.endsWith('node_modules/glob-parent')) versions.push(entry.version)
        }
    } else {
        const walk = (dependencies) => {
            for (const [name, entry] of Object.entries(dependencies ?? {})) {
                if (name === 'glob-parent') versions.push(entry.version)
                walk(entry.dependencies)
            }
        }
        walk(lock.dependencies)
    }

    assert.ok(versions.length > 0, 'the lockfile resolves no glob-parent')

    for (const version of versions) {
        assert.ok(semver.gte(version, '5.1.2'), `glob-parent ${version} is below 5.1.2`)
    }
})

test('package.json overrides uuid for node-notifier, whose own range stops at 8', () => {
    assert.equal(manifest.overrides['node-notifier'].uuid, '^11.1.1')
})

test('every uuid the lockfile resolves is at or above the fixed 11.1.1', () => {
    const versions = Object.entries(lock.packages ?? {})
        .filter(([path]) => path.endsWith('node_modules/uuid'))
        .map(([, entry]) => entry.version)

    assert.ok(versions.length > 0, 'the lockfile resolves no uuid')

    for (const version of versions) {
        assert.ok(semver.gte(version, '11.1.1'), `uuid ${version} is below 11.1.1`)
    }
})

test('the notifier module that calls uuid loads and generates an identifier with the overridden copy', () => {
    const notifierRequire = createRequire(require.resolve('node-notifier/package.json', { paths: [root] }))
    const { v4 } = notifierRequire('uuid')

    assert.match(v4(), /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/)
    assert.doesNotThrow(() => notifierRequire('./notifiers/toaster.js'))
})

test('package.json overrides css-what for css-select, whose own range stops at 5', () => {
    assert.equal(manifest.overrides['css-select']['css-what'], '^8.1.0')
})

test('every css-what the lockfile resolves is at or above the fixed 8.1.0', () => {
    const versions = Object.entries(lock.packages ?? {})
        .filter(([path]) => path.endsWith('node_modules/css-what'))
        .map(([, entry]) => entry.version)

    assert.ok(versions.length > 0, 'the lockfile resolves no css-what')

    for (const version of versions) {
        assert.ok(semver.gte(version, '8.1.0'), `css-what ${version} is below 8.1.0`)
    }
})

test('svgo selects through css-select with the overridden css-what', () => {
    const svgoRequire = createRequire(require.resolve('svgo/package.json', { paths: [root] }))
    const selectRequire = createRequire(svgoRequire.resolve('css-select/package.json'))
    const { optimize } = svgoRequire('svgo')

    assert.equal(selectRequire('css-what/package.json').version, '8.1.0')

    const svg = '<svg xmlns="http://www.w3.org/2000/svg"><style>g > rect{stroke:blue}</style><g><rect/></g><rect/></svg>'
    const { data } = optimize(svg)

    assert.equal(data, '<svg xmlns="http://www.w3.org/2000/svg"><rect style="stroke:#00f"/><rect/></svg>')
})

test('package.json overrides domutils for css-select, whose own range stops at 2', () => {
    assert.equal(manifest.overrides['css-select'].domutils, '^4.1.0')
})

test('every domutils and postcss-selector-parser the lockfile resolves is at or above its fixed version', () => {
    for (const [name, fixed] of [['domutils', '4.1.0'], ['postcss-selector-parser', '6.1.6']]) {
        const versions = Object.entries(lock.packages ?? {})
            .filter(([path]) => path.endsWith(`node_modules/${name}`))
            .map(([, entry]) => entry.version)

        assert.ok(versions.length > 0, `the lockfile resolves no ${name}`)

        for (const version of versions) {
            assert.ok(semver.gte(version, fixed), `${name} ${version} is below ${fixed}`)
        }
    }
})

test('svgo still loads and inlines a style with the overridden domutils', () => {
    const svgoRequire = createRequire(require.resolve('svgo/package.json', { paths: [root] }))
    const { optimize } = svgoRequire('svgo')
    const svg = '<svg xmlns="http://www.w3.org/2000/svg"><style>g > rect{stroke:blue}</style><g><rect/></g><rect/></svg>'

    assert.equal(optimize(svg).data, '<svg xmlns="http://www.w3.org/2000/svg"><rect style="stroke:#00f"/><rect/></svg>')
})
