import express from 'express';
import pino from 'pino';
import QRCode from 'qrcode';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const SESSION_DIR = path.join(__dirname, 'session');
const PORT = Number(process.env.WA_WORKER_PORT || 4010);
const LARAVEL_URL = (process.env.LARAVEL_API_URL || 'http://127.0.0.1:8091').replace(/\/$/, '');

const app = express();
app.use(express.json({ limit: '15mb' }));

let sock = null;
let baileysMod = null;
let protoPatched = false;
let connectionStatus = 'disconnected';
let latestQrDataUrl = null;
let connectedUser = null;
let startingPromise = null;

function patchAudioStickerProto(proto) {
    if (protoPatched || !proto) {
        return;
    }

    const origCtxEncode = proto.ContextInfo.encode;
    proto.ContextInfo.encode = function encodeWithExperience(m, w) {
        const writer = origCtxEncode.call(this, m, w);
        if (m && Array.isArray(m.experienceIds) && m.experienceIds.length > 0) {
            const inner = writer.uint32((82 << 3) | 2).fork();
            for (const id of m.experienceIds) {
                inner.uint32(id);
            }
            inner.ldelim();
        }
        return writer;
    };

    const origStkEncode = proto.Message.StickerMessage.encode;
    proto.Message.StickerMessage.encode = function encodeWithAudio(m, w) {
        const writer = origStkEncode.call(this, m, w);
        if (m && m.audioMessage != null) {
            proto.Message.AudioMessage.encode(m.audioMessage, writer.uint32((26 << 3) | 2).fork()).ldelim();
        }
        return writer;
    };

    const origMsgEncode = proto.Message.encode;
    proto.Message.encode = function encodeWithAudioSticker(m, w) {
        const writer = origMsgEncode.call(this, m, w);
        if (m && m.audioStickerMessage != null) {
            proto.Message.FutureProofMessage.encode(m.audioStickerMessage, writer.uint32((134 << 3) | 2).fork()).ldelim();
        }
        return writer;
    };

    protoPatched = true;
}

async function deliverStickerToJid(jid, { stickerBuffer, audioBuffer, stickerType, quotedMsg = null }) {
    if (audioBuffer && baileysMod?.prepareWAMessageMedia && baileysMod?.proto) {
        const { prepareWAMessageMedia, generateMessageIDV2, proto } = baileysMod;
        patchAudioStickerProto(proto);

        const [stickerMedia, audioMedia] = await Promise.all([
            prepareWAMessageMedia(
                { sticker: stickerBuffer },
                { upload: sock.waUploadToServer }
            ),
            prepareWAMessageMedia(
                { audio: audioBuffer, mimetype: 'audio/ogg; codecs=opus' },
                { upload: sock.waUploadToServer }
            ),
        ]);

        const stickerMsg = proto.Message.StickerMessage.fromObject({
            ...stickerMedia.stickerMessage,
            isAnimated: true,
            stickerSentTs: Math.floor(Date.now() / 1000),
        });
        stickerMsg.contextInfo = proto.ContextInfo.fromObject({});
        stickerMsg.contextInfo.experienceIds = [13007];
        stickerMsg.audioMessage = audioMedia.audioMessage;

        const msg = proto.Message.fromObject({});
        msg.audioStickerMessage = proto.Message.FutureProofMessage.fromObject({
            message: proto.Message.fromObject({
                stickerMessage: stickerMsg,
            }),
        });

        const messageId = typeof generateMessageIDV2 === 'function'
            ? generateMessageIDV2(sock.user?.id)
            : undefined;

        await sock.relayMessage(jid, msg, { messageId });
        return 'audio_sticker';
    }

    const opts = quotedMsg ? { quoted: quotedMsg } : undefined;
    await sock.sendMessage(jid, { sticker: stickerBuffer }, opts);
    return stickerType || 'static';
}

function extractIncomingText(m) {
    const msg = m?.message;
    if (!msg) return '';
    return (
        msg.conversation ||
        msg.extendedTextMessage?.text ||
        msg.imageMessage?.caption ||
        msg.videoMessage?.caption ||
        ''
    ).trim();
}

async function handleIncomingMessage(m) {
    if (!m || m.key?.fromMe) return;
    const remoteJid = m.key?.remoteJid;
    if (!remoteJid || remoteJid === 'status@broadcast' || remoteJid.endsWith('@g.us')) return;

    const text = extractIncomingText(m);
    if (!text) return;

    const linkMatch = text.match(/^LINK\s+([A-Za-z0-9-]+)$/i);
    if (linkMatch) {
        const code = linkMatch[1].toUpperCase();
        const phone = remoteJid.endsWith('@s.whatsapp.net') ? remoteJid.replace(/@.*/, '') : null;

        try {
            const resp = await fetch(`${LARAVEL_URL}/api/wa-worker/link`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ code, jid: remoteJid, phone }),
            });
            const data = await resp.json().catch(() => ({}));

            if (resp.ok && data.ok) {
                await sock.sendMessage(
                    remoteJid,
                    { text: `Akun *${data.user_name || 'YUME STICKER'}* berhasil ditautkan selamanya. Sekarang Anda bisa langsung menerima stiker dari web!` },
                    { quoted: m }
                );
            } else {
                await sock.sendMessage(
                    remoteJid,
                    { text: data.message || `Kode tautan ${code} tidak valid atau tidak ditemukan.` },
                    { quoted: m }
                );
            }
        } catch {
            // Ignore transient bridge errors
        }
        return;
    }

    const claimMatch = text.match(/^AMBIL\s+([A-Za-z0-9-]+)$/i);
    if (claimMatch) {
        const code = claimMatch[1].toUpperCase();
        try {
            const resp = await fetch(`${LARAVEL_URL}/api/wa-worker/sticker/${encodeURIComponent(code)}`, {
                headers: { Accept: 'application/json' },
            });
            const data = await resp.json().catch(() => ({}));

            if (!resp.ok || !data.ok || !data.image_base64) {
                await sock.sendMessage(
                    remoteJid,
                    { text: data.message || `Stiker dengan kode ${code} tidak ditemukan.` },
                    { quoted: m }
                );
                return;
            }

            const stickerBuffer = Buffer.from(data.image_base64, 'base64');
            const audioBuffer = data.audio_base64 ? Buffer.from(data.audio_base64, 'base64') : null;
            await deliverStickerToJid(remoteJid, {
                stickerBuffer,
                audioBuffer,
                stickerType: data.sticker_type,
                quotedMsg: m,
            });
        } catch {
            await sock.sendMessage(remoteJid, { text: 'Gagal mengambil stiker dari server.' }, { quoted: m });
        }
    }
}

async function ensureSocket() {
    if (sock && connectionStatus === 'connected') {
        return sock;
    }
    if (startingPromise) {
        return startingPromise;
    }

    startingPromise = (async () => {
        baileysMod = await import('@whiskeysockets/baileys');
        const makeWASocket = baileysMod.default || baileysMod.makeWASocket;
        const { useMultiFileAuthState, DisconnectReason, fetchLatestBaileysVersion, proto } = baileysMod;

        patchAudioStickerProto(proto);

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

        sock.ev.on('messages.upsert', async ({ messages, type }) => {
            if (type !== 'notify' || !Array.isArray(messages)) return;
            for (const msg of messages) {
                await handleIncomingMessage(msg);
            }
        });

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
        audioStickerProto: protoPatched,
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
            message: error?.message || 'Gagal memulai sesi Baileys.',
        });
    }
});

app.post('/send-sticker', async (req, res) => {
    const {
        phone,
        jid: directJid,
        image_url: imageUrl,
        audio_url: audioUrl,
        image_base64: imageBase64,
        audio_base64: audioBase64,
        sticker_type: stickerType,
    } = req.body || {};

    if ((!directJid && !phone) || (!imageBase64 && !imageUrl)) {
        return res.status(422).json({ message: 'Target WA dan media stiker wajib dikirim.' });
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
        const jid = directJid || `${String(phone).replace(/\D/g, '')}@s.whatsapp.net`;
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

        let audioBuffer = null;
        if (stickerType === 'audio' && (audioBase64 || audioUrl)) {
            if (audioBase64) {
                audioBuffer = Buffer.from(audioBase64, 'base64');
            } else {
                const audRes = await fetch(audioUrl);
                if (audRes.ok) {
                    audioBuffer = Buffer.from(await audRes.arrayBuffer());
                }
            }
        }

        const deliveredType = await deliverStickerToJid(jid, {
            stickerBuffer,
            audioBuffer,
            stickerType,
        });

        return res.json({
            ok: true,
            jid,
            sticker_type: deliveredType,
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
