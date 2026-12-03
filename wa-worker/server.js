import express from 'express';
import pino from 'pino';
import QRCode from 'qrcode';
import crypto from 'node:crypto';
import fs from 'node:fs';
import https from 'node:https';
import path from 'node:path';
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';

const require = createRequire(import.meta.url);
const protobuf = require('protobufjs/minimal');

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
const pendingAudioStickers = new Map();

function patchAudioStickerProto(proto) {
    if (protoPatched || !proto) {
        return;
    }

    const origEncode = proto.Message.encode.bind(proto.Message);
    proto.Message.encode = function encodeWithAudioSticker(message, writer) {
        const sha = message?.stickerMessage?.fileSha256;
        const key = sha ? Buffer.from(sha).toString('base64') : null;

        if (key && pendingAudioStickers.has(key)) {
            const audioMsg = pendingAudioStickers.get(key);
            const w = writer || protobuf.Writer.create();

            const stickerBuf = proto.Message.StickerMessage.encode(message.stickerMessage).finish();
            const audioBuf = proto.Message.AudioMessage.encode(audioMsg).finish();

            const stickerWithAudio = Buffer.concat([
                stickerBuf,
                protobuf.Writer.create().uint32((26 << 3) | 2).bytes(audioBuf).finish(),
            ]);

            const innerMessage = protobuf.Writer.create()
                .uint32((26 << 3) | 2)
                .bytes(stickerWithAudio)
                .finish();

            const futureProof = protobuf.Writer.create()
                .uint32((1 << 3) | 2)
                .bytes(innerMessage)
                .finish();

            w.uint32((134 << 3) | 2).bytes(futureProof);

            const rest = { ...message };
            delete rest.stickerMessage;
            origEncode(rest, w);

            return w;
        }

        return origEncode(message, writer);
    };

    protoPatched = true;
}

function buildWhatsAppExif({ packId, packName, authorName, emojis }) {
    const cleanPack = String(packName || '').trim() || 'Yume Pack';
    const cleanAuthor = String(authorName || '').trim() || 'YUME STICKER';
    const cleanEmojis = Array.isArray(emojis) && emojis.length > 0 ? emojis : ['🎧'];
    const payload = Buffer.from(
        JSON.stringify({
            'sticker-pack-id': String(packId || 'com.yume.sticker'),
            'sticker-pack-name': cleanPack,
            'sticker-pack-publisher': cleanAuthor,
            emojis: cleanEmojis,
        }),
        'utf8'
    );
    const header = Buffer.from([
        0x49, 0x49, 0x2A, 0x00,
        0x08, 0x00, 0x00, 0x00,
        0x01, 0x00,
        0x41, 0x57, 0x07, 0x00,
        0x00, 0x00, 0x00, 0x00,
        0x16, 0x00, 0x00, 0x00,
    ]);
    header.writeUInt32LE(payload.length, 14);
    return Buffer.concat([header, payload]);
}

function readWebpDimensions(chunks) {
    const vp8x = chunks.find((c) => c.id === 'VP8X');
    if (vp8x && vp8x.data.length >= 10) {
        return {
            w: 1 + (vp8x.data[4] | (vp8x.data[5] << 8) | (vp8x.data[6] << 16)),
            h: 1 + (vp8x.data[7] | (vp8x.data[8] << 8) | (vp8x.data[9] << 16)),
            hasAlpha: Boolean(vp8x.data[0] & 0x10),
            isAnim: Boolean(vp8x.data[0] & 0x02),
        };
    }
    const vp8l = chunks.find((c) => c.id === 'VP8L');
    if (vp8l && vp8l.data.length >= 5 && vp8l.data[0] === 0x2F) {
        const [, b1, b2, b3, b4] = vp8l.data;
        return {
            w: 1 + (b1 | ((b2 & 0x3F) << 8)),
            h: 1 + ((b2 >> 6) | (b3 << 2) | ((b4 & 0x0F) << 10)),
            hasAlpha: Boolean(b4 & 0x10),
            isAnim: false,
        };
    }
    const vp8 = chunks.find((c) => c.id === 'VP8 ');
    if (vp8 && vp8.data.length >= 10 && vp8.data[3] === 0x9D && vp8.data[4] === 0x01 && vp8.data[5] === 0x2A) {
        return {
            w: vp8.data.readUInt16LE(6) & 0x3FFF,
            h: vp8.data.readUInt16LE(8) & 0x3FFF,
            hasAlpha: chunks.some((c) => c.id === 'ALPH'),
            isAnim: false,
        };
    }
    return {
        w: 512,
        h: 512,
        hasAlpha: chunks.some((c) => c.id === 'ALPH'),
        isAnim: chunks.some((c) => c.id === 'ANIM'),
    };
}

function injectExifIntoWebp(webpBuf, metadata) {
    try {
        if (
            !Buffer.isBuffer(webpBuf) ||
            webpBuf.length < 12 ||
            webpBuf.subarray(0, 4).toString('ascii') !== 'RIFF' ||
            webpBuf.subarray(8, 12).toString('ascii') !== 'WEBP'
        ) {
            return webpBuf;
        }

        const chunks = [];
        let off = 12;
        while (off + 8 <= webpBuf.length) {
            const id = webpBuf.subarray(off, off + 4).toString('ascii');
            const size = webpBuf.readUInt32LE(off + 4);
            if (off + 8 + size > webpBuf.length) break;
            chunks.push({ id, data: webpBuf.subarray(off + 8, off + 8 + size) });
            off += 8 + size + (size % 2);
        }

        const filtered = chunks.filter((c) => c.id !== 'EXIF');
        let vp8x = filtered.find((c) => c.id === 'VP8X');
        if (!vp8x) {
            const { w, h, hasAlpha, isAnim } = readWebpDimensions(filtered);
            const vp8xData = Buffer.alloc(10);
            let flags = 0x08;
            if (hasAlpha) flags |= 0x10;
            if (isAnim) flags |= 0x02;
            if (filtered.some((c) => c.id === 'ICCP')) flags |= 0x20;
            if (filtered.some((c) => c.id === 'XMP ')) flags |= 0x04;
            vp8xData.writeUInt32LE(flags, 0);
            vp8xData[4] = (w - 1) & 0xFF;
            vp8xData[5] = ((w - 1) >> 8) & 0xFF;
            vp8xData[6] = ((w - 1) >> 16) & 0xFF;
            vp8xData[7] = (h - 1) & 0xFF;
            vp8xData[8] = ((h - 1) >> 8) & 0xFF;
            vp8xData[9] = ((h - 1) >> 16) & 0xFF;
            filtered.unshift({ id: 'VP8X', data: vp8xData });
        } else {
            vp8x.data = Buffer.from(vp8x.data);
            vp8x.data[0] = vp8x.data[0] | 0x08;
        }

        filtered.push({ id: 'EXIF', data: buildWhatsAppExif(metadata) });

        const parts = [Buffer.from('WEBP', 'ascii')];
        for (const c of filtered) {
            const hdr = Buffer.alloc(8);
            hdr.write(c.id, 0, 4, 'ascii');
            hdr.writeUInt32LE(c.data.length, 4);
            parts.push(hdr, c.data);
            if (c.data.length % 2 === 1) parts.push(Buffer.from([0x00]));
        }
        const body = Buffer.concat(parts);
        const riff = Buffer.alloc(8);
        riff.write('RIFF', 0, 4, 'ascii');
        riff.writeUInt32LE(body.length, 4);
        return Buffer.concat([riff, body]);
    } catch {
        return webpBuf;
    }
}

const NEWSLETTER_MEDIA_PATH_MAP = {
    image: '/newsletter/newsletter-image',
    video: '/newsletter/newsletter-video',
    document: '/newsletter/newsletter-document',
    audio: '/newsletter/newsletter-audio',
    sticker: '/newsletter/newsletter-image',
    'thumbnail-link': '/newsletter/newsletter-thumbnail-link',
};

let cachedMediaConn = null;

async function getNewsletterMediaConn(activeSock, forceRefresh = false) {
    const now = Date.now();
    if (!forceRefresh && cachedMediaConn && now - cachedMediaConn.fetchedAt < 5 * 60 * 1000) {
        return cachedMediaConn;
    }

    const iqResult = await activeSock.query({
        tag: 'iq',
        attrs: { to: 's.whatsapp.net', xmlns: 'w:m', type: 'set' },
        content: [{ tag: 'media_conn', attrs: {} }],
    });

    const mediaConnNode = Array.isArray(iqResult?.content)
        ? iqResult.content.find((node) => node?.tag === 'media_conn')
        : null;

    if (!mediaConnNode?.attrs?.auth) {
        throw new Error('Failed to fetch WhatsApp media_conn for newsletter upload');
    }

    const hosts = (mediaConnNode.content || [])
        .filter((node) => node?.tag === 'host' && node?.attrs?.hostname)
        .map((node) => node.attrs.hostname);

    cachedMediaConn = {
        auth: mediaConnNode.attrs.auth,
        hosts,
        fetchedAt: now,
    };

    return cachedMediaConn;
}

function uploadStreamToCdn(url, filePath, timeoutMs = 30000) {
    return new Promise((resolve, reject) => {
        const parsed = new URL(url);
        const stat = fs.statSync(filePath);
        const req = https.request(
            {
                hostname: parsed.hostname,
                path: `${parsed.pathname}${parsed.search}`,
                method: 'POST',
                timeout: timeoutMs,
                headers: {
                    'Content-Type': 'application/octet-stream',
                    'Content-Length': stat.size,
                    Origin: 'https://web.whatsapp.com',
                },
            },
            (res) => {
                const chunks = [];
                res.on('data', (chunk) => chunks.push(chunk));
                res.on('end', () => {
                    const body = Buffer.concat(chunks).toString('utf8');
                    try {
                        resolve(JSON.parse(body));
                    } catch {
                        resolve({ raw: body, statusCode: res.statusCode });
                    }
                });
            }
        );

        req.on('error', reject);
        req.on('timeout', () => {
            req.destroy(new Error('Newsletter media upload timed out'));
        });

        fs.createReadStream(filePath).pipe(req);
    });
}

function makeNewsletterUpload(activeSock) {
    return async (filePath, { mediaType, fileEncSha256B64, timeoutMs }) => {
        const routePath = NEWSLETTER_MEDIA_PATH_MAP[mediaType] || '/newsletter/newsletter-image';
        const token = encodeURIComponent(
            String(fileEncSha256B64 || '').replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '')
        );

        let mediaConn = await getNewsletterMediaConn(activeSock, false);
        for (let attempt = 0; attempt < 2; attempt += 1) {
            for (const hostname of mediaConn.hosts) {
                const auth = encodeURIComponent(mediaConn.auth);
                const url = `https://${hostname}${routePath}/${token}?auth=${auth}&token=${token}`;
                try {
                    const result = await uploadStreamToCdn(url, filePath, timeoutMs || 30000);
                    console.log('[WA Newsletter Upload]', mediaType, hostname, JSON.stringify(result));
                    if (result?.url || result?.direct_path) {
                        return {
                            mediaUrl: result.url,
                            directPath: result.direct_path,
                            meta_hmac: result.meta_hmac,
                            fbid: result.fbid,
                            ts: result.ts,
                            handle: result.handle,
                        };
                    }
                } catch (err) {
                    console.error('[WA Newsletter Upload Error]', mediaType, hostname, err?.message || err);
                }
            }
            mediaConn = await getNewsletterMediaConn(activeSock, true);
        }

        throw new Error(`Newsletter media upload failed for ${mediaType}`);
    };
}

function createNewsletterAckWaiter(messageId, timeoutMs = 4000) {
    if (!sock?.ws) {
        return null;
    }

    return new Promise((resolve) => {
        const timer = setTimeout(() => {
            sock.ws.off('CB:ack,class:message', onAck);
            resolve(null);
        }, timeoutMs);

        function onAck(stanza) {
            if (stanza?.attrs?.id === messageId) {
                clearTimeout(timer);
                sock.ws.off('CB:ack,class:message', onAck);
                resolve(stanza.attrs);
            }
        }

        sock.ws.on('CB:ack,class:message', onAck);
    });
}

async function deliverStickerToJid(jid, { stickerBuffer, audioBuffer, stickerType, packName, authorName, emojis, packId, quotedMsg = null }) {
    const finalStickerBuffer = injectExifIntoWebp(stickerBuffer, {
        packId,
        packName,
        authorName,
        emojis,
    });
    const isNewsletter = jid.endsWith('@newsletter');
    const uploader = isNewsletter ? makeNewsletterUpload(sock) : sock.waUploadToServer;

    if (audioBuffer && baileysMod?.prepareWAMessageMedia && baileysMod?.proto) {
        const { prepareWAMessageMedia, proto } = baileysMod;
        patchAudioStickerProto(proto);

        const [stickerMedia, audioMedia] = await Promise.all([
            prepareWAMessageMedia(
                { sticker: finalStickerBuffer },
                { upload: uploader, jid }
            ),
            prepareWAMessageMedia(
                { audio: audioBuffer, mimetype: 'audio/ogg; codecs=opus', ptt: false },
                { upload: uploader, jid }
            ),
        ]);

        const isAnimated = finalStickerBuffer.includes(Buffer.from('ANIM')) || stickerType === 'animated';
        stickerMedia.stickerMessage.width = 512;
        stickerMedia.stickerMessage.height = 512;
        stickerMedia.stickerMessage.isAnimated = isAnimated;
        stickerMedia.stickerMessage.stickerSentTs = Date.now();
        stickerMedia.stickerMessage.isAvatar = false;
        stickerMedia.stickerMessage.isAiSticker = false;
        stickerMedia.stickerMessage.isLottie = false;

        audioMedia.audioMessage.ptt = false;
        audioMedia.audioMessage.seconds = Math.max(1, Math.round(audioMedia.audioMessage.seconds || 1));

        const key = Buffer.from(stickerMedia.stickerMessage.fileSha256).toString('base64');
        pendingAudioStickers.set(key, audioMedia.audioMessage);

        const messageId = '3EB0' + crypto.randomBytes(9).toString('hex').toUpperCase();
        const relayOpts = isNewsletter
            ? { messageId, additionalAttributes: { mediatype: 'sticker' } }
            : { messageId };
        const ackPromise = isNewsletter ? createNewsletterAckWaiter(messageId) : null;

        try {
            if (isNewsletter) {
                const bytes = proto.Message.encode({ stickerMessage: stickerMedia.stickerMessage }).finish();
                await sock.sendNode({
                    tag: 'message',
                    attrs: {
                        to: jid,
                        id: messageId,
                        type: 'media',
                    },
                    content: [
                        {
                            tag: 'plaintext',
                            attrs: { mediatype: 'sticker' },
                            content: bytes,
                        },
                    ],
                });
            } else {
                await sock.relayMessage(
                    jid,
                    { stickerMessage: stickerMedia.stickerMessage },
                    relayOpts
                );
            }
            if (ackPromise) {
                const ack = await ackPromise;
                if (ack?.error) {
                    throw new Error(`WhatsApp Channel menolak stiker suara (ACK error ${ack.error}).`);
                }
            }
        } finally {
            pendingAudioStickers.delete(key);
        }

        return 'audio_sticker';
    }

    if (isNewsletter && baileysMod?.prepareWAMessageMedia && baileysMod?.proto) {
        const { prepareWAMessageMedia, proto } = baileysMod;
        const stickerMedia = await prepareWAMessageMedia(
            { sticker: finalStickerBuffer },
            { upload: uploader, jid }
        );
        const isAnimated = finalStickerBuffer.includes(Buffer.from('ANIM')) || stickerType === 'animated';
        stickerMedia.stickerMessage.width = 512;
        stickerMedia.stickerMessage.height = 512;
        stickerMedia.stickerMessage.isAnimated = isAnimated;
        stickerMedia.stickerMessage.stickerSentTs = Date.now();
        stickerMedia.stickerMessage.isAvatar = false;
        stickerMedia.stickerMessage.isAiSticker = false;
        stickerMedia.stickerMessage.isLottie = false;

        const messageId = '3EB0' + crypto.randomBytes(9).toString('hex').toUpperCase();
        const ackPromise = createNewsletterAckWaiter(messageId);
        const bytes = proto.Message.encode({ stickerMessage: stickerMedia.stickerMessage }).finish();
        await sock.sendNode({
            tag: 'message',
            attrs: {
                to: jid,
                id: messageId,
                type: 'media',
            },
            content: [
                {
                    tag: 'plaintext',
                    attrs: { mediatype: 'sticker' },
                    content: bytes,
                },
            ],
        });
        if (ackPromise) {
            const ack = await ackPromise;
            if (ack?.error) {
                throw new Error(`WhatsApp Channel menolak stiker (ACK error ${ack.error}).`);
            }
        }
        return 'sticker';
    }

    const opts = quotedMsg ? { quoted: quotedMsg } : undefined;
    await sock.sendMessage(jid, { sticker: finalStickerBuffer }, opts);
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
                packName: data.pack_name,
                authorName: data.author_name,
                emojis: data.emojis,
                packId: data.share_code || `com.yume.sticker.${data.sticker_id || '1'}`,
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

        sock.ws.on('CB:ack,class:message', (stanza) => {
            if (stanza?.attrs?.error || stanza?.attrs?.from?.endsWith('@newsletter')) {
                console.log('[WA ACK]', JSON.stringify(stanza.attrs));
            }
        });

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

app.get('/channel-info', async (req, res) => {
    const invite = String(req.query?.invite || '').trim();
    const match = invite.match(/(?:whatsapp\.com\/channel\/)?([A-Za-z0-9_-]+)/);
    if (!match) {
        return res.status(422).json({ message: 'Invite saluran tidak valid.' });
    }
    if (!sock || connectionStatus !== 'connected') {
        return res.status(503).json({ message: 'WhatsApp belum terhubung.', status: connectionStatus });
    }
    try {
        const meta = await sock.newsletterMetadata('invite', match[1]);
        let jidMeta = null;
        if (meta?.id) {
            jidMeta = await sock.newsletterMetadata('jid', meta.id).catch(() => null);
        }
        return res.json({ ok: true, channel: jidMeta || meta });
    } catch (error) {
        return res.status(500).json({ message: error?.message || 'Gagal membaca info saluran.' });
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
        sticker_id: stickerId,
        pack_name: packName,
        author_name: authorName,
        emojis,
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
        let jid = directJid || '';
        const rawTarget = String(directJid || phone || '').trim();
        const channelMatch = rawTarget.match(/whatsapp\.com\/channel\/([A-Za-z0-9_-]+)/i);
        if (channelMatch) {
            const meta = await sock.newsletterMetadata('invite', channelMatch[1]);
            if (!meta?.id) {
                return res.status(404).json({ message: 'Saluran WhatsApp tidak ditemukan.' });
            }
            jid = meta.id;
        } else if (!jid) {
            jid = `${String(phone).replace(/\D/g, '')}@s.whatsapp.net`;
        }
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
            packName,
            authorName,
            emojis,
            packId: stickerId ? `com.yume.sticker.${stickerId}` : undefined,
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
