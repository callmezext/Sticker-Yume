import express from 'express';
import pino from 'pino';
import QRCode from 'qrcode';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const SESSION_DIR = path.join(__dirname, 'session');
const PORT = Number(process.env.WA_WORKER_PORT || 4010);

const app = express();
app.use(express.json({ limit: '10mb' }));

let sock = null;
let connectionStatus = 'disconnected';
let latestQrDataUrl = null;
let connectedUser = null;
let startingPromise = null;

async function ensureSocket() {
    if (sock && connectionStatus === 'connected') {
        return sock;
    }
    if (startingPromise) {
        return startingPromise;
    }

    startingPromise = (async () => {
        const baileys = await import('@whiskeysockets/baileys');
        const makeWASocket = baileys.default || baileys.makeWASocket;
        const { useMultiFileAuthState, DisconnectReason, fetchLatestBaileysVersion } = baileys;

        fs.mkdirSync(SESSION_DIR, { recursive: true });
        const { state, saveCreds } = await useMultiFileAuthState(SESSION_DIR);
        const { version } = await fetchLatestBaileysVersion().catch(() => ({ version: [2, 3000, 1015901307] }));

        connectionStatus = 'connecting';
        latestQrDataUrl = null;

        sock = makeWASocket({
            version,
            auth: state,
            logger: pino({ level: 'silent' }),
            browser: ['YUME STICKER', 'Chrome', '1.0.0'],
            printQRInTerminal: false,
        });

        sock.ev.on('creds.update', saveCreds);

        sock.ev.on('connection.update', async (update) => {
            const { connection, lastDisconnect, qr } = update;

            if (qr) {
                connectionStatus = 'pairing';
                latestQrDataUrl = await QRCode.toDataURL(qr, { margin: 2, width: 280 });
            }

            if (connection === 'open') {
                connectionStatus = 'connected';
                latestQrDataUrl = null;
                connectedUser = sock?.user || null;
            } else if (connection === 'close') {
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const loggedOut = statusCode === DisconnectReason?.loggedOut;
                connectionStatus = loggedOut ? 'logged_out' : 'disconnected';
                connectedUser = null;
                sock = null;
                if (loggedOut && fs.existsSync(SESSION_DIR)) {
                    fs.rmSync(SESSION_DIR, { recursive: true, force: true });
                }
            }
        });

        // Wait up to 5s for initial QR or open connection event
        const deadline = Date.now() + 5000;
        while (Date.now() < deadline && !latestQrDataUrl && connectionStatus !== 'connected') {
            await new Promise((resolve) => setTimeout(resolve, 250));
        }
        return sock;
    })();

    try {
        return await startingPromise;
    } finally {
        startingPromise = null;
    }
}

app.get('/health', (_req, res) => {
    res.json({
        ok: true,
        status: connectionStatus,
        user: connectedUser,
    });
});

app.post('/connect', async (_req, res) => {
    try {
        await ensureSocket();
        res.json({
            status: connectionStatus,
            qr: latestQrDataUrl,
            user: connectedUser,
        });
    } catch (error) {
        res.status(500).json({
            status: 'error',
            message: error?.message || 'Gagal memulai sesi ourin-baileys.',
        });
    }
});

app.post('/send-sticker', async (req, res) => {
    const {
        phone,
        image_url: imageUrl,
        audio_url: audioUrl,
        image_base64: imageBase64,
        audio_base64: audioBase64,
        sticker_type: stickerType,
    } = req.body || {};

    if (!phone || (!imageBase64 && !imageUrl)) {
        return res.status(422).json({ message: 'phone dan media stiker wajib dikirim.' });
    }

    if (!sock || connectionStatus !== 'connected') {
        if (fs.existsSync(path.join(SESSION_DIR, 'creds.json'))) {
            await ensureSocket();
        }
    }

    if (!sock || connectionStatus !== 'connected') {
        return res.status(503).json({
            message: 'WhatsApp belum terhubung. Scan QR di Dashboard Admin terlebih dahulu.',
            status: connectionStatus,
        });
    }

    try {
        const jid = `${String(phone).replace(/\D/g, '')}@s.whatsapp.net`;
        let stickerBuffer;
        if (imageBase64) {
            stickerBuffer = Buffer.from(imageBase64, 'base64');
        } else {
            const imgRes = await fetch(imageUrl);
            if (!imgRes.ok) {
                throw new Error(`Gagal mengunduh file stiker (${imgRes.status}).`);
            }
            stickerBuffer = Buffer.from(await imgRes.arrayBuffer());
        }

        await sock.sendMessage(jid, {
            sticker: stickerBuffer,
        });

        if (stickerType === 'audio' && (audioBase64 || audioUrl)) {
            let audioBuffer = null;
            if (audioBase64) {
                audioBuffer = Buffer.from(audioBase64, 'base64');
            } else {
                const audRes = await fetch(audioUrl);
                if (audRes.ok) {
                    audioBuffer = Buffer.from(await audRes.arrayBuffer());
                }
            }
            if (audioBuffer) {
                await sock.sendMessage(jid, {
                    audio: audioBuffer,
                    mimetype: 'audio/ogg; codecs=opus',
                    ptt: true,
                });
            }
        }

        return res.json({
            ok: true,
            jid,
            sticker_type: stickerType,
        });
    } catch (error) {
        return res.status(500).json({
            message: error?.message || 'Gagal mengirim stiker ke WhatsApp.',
        });
    }
});

app.listen(PORT, '127.0.0.1', () => {
    console.log(`YUME WA Worker (@whiskeysockets/baileys) listening on http://127.0.0.1:${PORT}`);
    if (fs.existsSync(path.join(SESSION_DIR, 'creds.json'))) {
        ensureSocket().catch(() => {});
    }
});
