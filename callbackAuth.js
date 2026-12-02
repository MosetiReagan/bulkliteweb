export default function callbackConfig() {
    const key = process.env.WA_SERVER_API_KEY
    if (typeof key !== 'string' || key.trim() === '') {
        throw new Error('WhatsApp callback authentication is not configured.')
    }

    // Never forward this credential to a redirect destination.
    return { headers: { 'X-WA-API-Key': key }, maxRedirects: 0, timeout: 10000 }
}
