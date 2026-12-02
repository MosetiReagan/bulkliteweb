import test from 'node:test'
import assert from 'node:assert/strict'
import { request } from 'node:http'
import { once } from 'node:events'
import createApp from '../httpApp.js'

function call(server, path, headers = {}, method = 'GET', body = '') {
    return new Promise((resolve, reject) => {
        const req = request({ hostname: '127.0.0.1', port: server.address().port, path, headers, method }, res => {
            let responseBody = ''
            res.on('data', chunk => { responseBody += chunk })
            res.on('end', () => resolve({ status: res.statusCode, body: responseBody }))
        })
        req.on('error', reject)
        req.end(body)
    })
}

test('guards every route and HTTP method before body parsing or handlers', async t => {
    const original = process.env.WA_SERVER_API_KEY
    process.env.WA_SERVER_API_KEY = 'integration-secret'
    let calls = 0
    const app = createApp((req, res) => { calls += 1; res.json({ success: true }) })
    const server = app.listen(0, '127.0.0.1')
    t.after(() => {
        server.close()
        if (original === undefined) delete process.env.WA_SERVER_API_KEY
        else process.env.WA_SERVER_API_KEY = original
    })
    await once(server, 'listening')

    for (const [path, method] of [['/sessions/server-status', 'GET'], ['/sessions/add', 'POST'], ['/sessions/delete/device_1', 'DELETE'], ['/chats/send?id=device_1', 'POST'], ['/groups/send?id=device_1', 'POST'], ['/unknown', 'GET']]) {
        assert.equal((await call(server, path, {}, method)).status, 401)
        assert.equal((await call(server, path, { 'X-WA-API-Key': 'incorrect' }, method)).status, 401)
        assert.equal(calls, 0)
    }
    assert.equal((await call(server, '/sessions/add', { 'Content-Type': 'application/json' }, 'POST', '{')).status, 401)
    assert.equal(calls, 0)
    assert.equal((await call(server, '/chats/send?id=device_1', { 'X-WA-API-Key': 'integration-secret' }, 'POST')).status, 200)
    assert.equal(calls, 1)
    delete process.env.WA_SERVER_API_KEY
    assert.equal((await call(server, '/sessions/server-status', { 'X-WA-API-Key': 'integration-secret' })).status, 503)
    assert.equal(calls, 1)
})
