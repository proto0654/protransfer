import test from 'node:test'
import assert from 'node:assert/strict'
import { readdirSync, readFileSync, existsSync } from 'node:fs'
import { execFileSync } from 'node:child_process'
import { join } from 'node:path'

const theme = 'wordpress/themes/protransfer'
const schema = JSON.parse(readFileSync('wordpress/plugins/pt-core/data/content.json', 'utf8'))

function phpFiles(dir) {
  return readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
    const path = join(dir, entry.name)
    if (entry.isDirectory()) return phpFiles(path)
    return entry.name.endsWith('.php') ? [path] : []
  })
}

test('content schema keys stay valid Carbon field names', () => {
  for (const key of Object.keys(schema)) {
    assert.match(key, /^[a-z][a-z0-9_]*$/, `Invalid Carbon field key: ${key}`)
    assert.ok(schema[key].label, `Missing label for ${key}`)
    assert.ok(schema[key].group, `Missing group for ${key}`)
    assert.ok(Object.hasOwn(schema[key], 'default'), `Missing default for ${key}`)
  }
})

test('every copy key used by the PHP templates exists in the schema', () => {
  const files = [...phpFiles(`${theme}/landing`), `${theme}/route.php`, `${theme}/hub-routes.php`]
  for (const file of files) {
    const source = readFileSync(file, 'utf8')
    for (const match of source.matchAll(/pt_copy\(\$copy,\s*'([a-z0-9_]+)'/g)) {
      assert.ok(schema[match[1]], `${file}: unknown copy key ${match[1]}`)
    }
  }
})

test('server-rendered templates replaced the Alpine content markers', () => {
  const files = phpFiles(`${theme}/landing`)
  for (const file of files) {
    const source = readFileSync(file, 'utf8')
    assert.ok(!source.includes('data-pt-copy'), `${file}: old data-pt-copy marker`)
    assert.ok(!source.includes('data-pt-placeholder'), `${file}: old data-pt-placeholder marker`)
    assert.ok(!source.includes('data-pt-site'), `${file}: old data-pt-site marker`)
  }
})

test('the static landing sources are gone', () => {
  const tracked = execFileSync('git', ['ls-files', 'index.html', 'preview.html', 'legal.html'], { encoding: 'utf8' })
    .split('\n')
    .filter(Boolean)
  assert.deepEqual(tracked, [], 'Static landing files must not be tracked')
  for (const file of ['preview.html', 'legal.html']) {
    assert.equal(existsSync(file), false, `${file} must not exist`)
  }
})
