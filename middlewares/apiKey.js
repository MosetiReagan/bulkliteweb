import { createHash, timingSafeEqual } from 'node:crypto'

const headerName = 'x-wa-api-key'
const digest = value => createHash('sha256').update(value).digest()

export default function apiKey(req, res, next) {
    const expected = process.env.WA_SERVER_API_KEY
    const provided = req.get(headerName)

    if (typeof expected !== 'string' || expected.trim() === '') {
        return res.status(503).json({ success: false, message: 'WhatsApp API authentication is not configured.' })
    }

    if (typeof provided !== 'string' || !timingSafeEqual(digest(expected), digest(provided))) {
        return res.status(401).json({ success: false, message: 'WhatsApp API authentication required.' })
    }

    return next()
}
