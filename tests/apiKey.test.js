import test from 'node:test'
import assert from 'node:assert/strict'
import apiKey from '../middlewares/apiKey.js'

function invoke(provided) {
    let continued = false
    const res = {
        statusCode: 200,
        status(code) { this.statusCode = code; return this },
        json(body) { this.body = body; return this },
    }
    apiKey({ get: name => name === 'x-wa-api-key' ? provided : undefined }, res, () => { continued = true })
    return { ...res, continued }
}

const original = process.env.WA_SERVER_API_KEY
test.after(() => {
    if (original === undefined) delete process.env.WA_SERVER_API_KEY
    else process.env.WA_SERVER_API_KEY = original
})

test('fails closed when the API key is missing, empty or whitespace', () => {
    for (const configured of [undefined, '', '   ']) {
        if (configured === undefined) delete process.env.WA_SERVER_API_KEY
        else process.env.WA_SERVER_API_KEY = configured
        const result = invoke('anything')
        assert.equal(result.statusCode, 503)
        assert.equal(result.continued, false)
    }
})

test('rejects missing, incorrect, repeated and different-length credentials', () => {
    process.env.WA_SERVER_API_KEY = 'test-secret'
    for (const provided of [undefined, '', 'wrong', 'test-secreu', 'test-secret, test-secret', ['test-secret'], 'x'.repeat(10000)]) {
        const result = invoke(provided)
        assert.equal(result.statusCode, 401)
        assert.equal(result.continued, false)
        assert.equal(JSON.stringify(result.body).includes('test-secret'), false)
    }
})

test('accepts only the exact configured credential, including Unicode', () => {
    for (const key of ['test-secret', '日本語-test-secret']) {
        process.env.WA_SERVER_API_KEY = key
        assert.equal(invoke(key).continued, true)
        assert.equal(invoke(key.toUpperCase()).continued, false)
    }
})
