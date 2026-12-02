import express from 'express'
import cors from 'cors'
import apiKey from './middlewares/apiKey.js'

// Keep application construction separate from the WhatsApp runtime and listener.
export default function createApp(routes) {
    const app = express()
    app.use(cors())
    app.use(apiKey)
    app.use(express.urlencoded({ extended: true }))
    app.use(express.json())
    app.use('/', routes)
    return app
}
