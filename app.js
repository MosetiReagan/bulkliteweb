import 'dotenv/config'
import { mkdirSync } from 'node:fs'
import { join } from 'node:path'
import dirname from './dirname.js'
import createApp from './httpApp.js'
import nodeCleanup from 'node-cleanup'
import routes from './routes.js'
import { init, cleanup } from './whatsapp.js'

mkdirSync(join(dirname, 'sessions'), { recursive: true, mode: 0o700 })

const app = createApp(routes)

const host = process.env.WA_SERVER_HOST || '127.0.0.1'
const port = parseInt(process.env.WA_SERVER_PORT ?? 8000)

const listenerCallback = () => {
    init()
    console.log(`Server is listening on http://${host ? host : 'localhost'}:${port}`)
}

app.listen(port, host, listenerCallback)

nodeCleanup(cleanup)

export default app
