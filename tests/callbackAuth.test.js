import test from 'node:test'
import assert from 'node:assert/strict'
import { readFile } from 'node:fs/promises'
import callbackConfig from '../callbackAuth.js'

const original = process.env.WA_SERVER_API_KEY
test.after(() => {
    if (original === undefined) delete process.env.WA_SERVER_API_KEY
    else process.env.WA_SERVER_API_KEY = original
})

test('callbacks fail closed without a credential', () => {
    for (const value of [undefined, '', '   ']) {
        if (value === undefined) delete process.env.WA_SERVER_API_KEY
        else process.env.WA_SERVER_API_KEY = value
        assert.throws(() => callbackConfig(), /authentication is not configured/)
    }
})

test('callbacks carry the key, time out and never follow redirects', () => {
    process.env.WA_SERVER_API_KEY = 'callback-test-secret'
    assert.deepEqual(callbackConfig(), {
        headers: { 'X-WA-API-Key': 'callback-test-secret' },
        maxRedirects: 0,
        timeout: 10000,
    })
})

test('only the two first-party runtime callbacks attach the service key', async () => {
    const runtime = await readFile(new URL('../whatsapp.js', import.meta.url), 'utf8')
    assert.equal((runtime.match(/callbackConfig\(\)/g) || []).length, 2)
    assert.ok(runtime.includes('(_0x48c10f,{},callbackConfig())'))
    assert.ok(runtime.includes("'message':_0x56c4e1['message']},callbackConfig())"))
})
