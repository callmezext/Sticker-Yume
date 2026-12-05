import express from 'express';
import pino from 'pino';
import QRCode from 'qrcode';
import crypto from 'node:crypto';
import fs from 'node:fs';
import https from 'node:https';
import dns from 'node:dns';
import path from 'node:path';

dns.setDefaultResultOrder('ipv4first');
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
const recentNewsletterMessages = new Map();

const AUTO_RELAY_STATE_FILE = path.join(__dirname, 'auto-relay-state.json');
const MAX_AUTO_RELAY_PENDING = 10;
const DEFAULT_AUTO_RELAY_STATE = {
    enabled: true,
    sourceJids: [
        '120363414149466166@newsletter',
        '120363331354525640@newsletter',
    ],
    targetJid: '120363432799967868@newsletter',
    packName: 'YUME STICKER',
    authorName: 'https://sticker.yume.tech',
    minIntervalMs: 120000,
    jitterMs: 60000,
    maxPerHour: 15,
    latestOnlyPerSource: true,
    lastRelayedAt: 0,
    lastRelayedBySource: {},
    recentIdsBySource: {},
};

function normalizeAutoRelayState(parsed) {
    const base = {
        ...DEFAULT_AUTO_RELAY_STATE,
        ...(parsed || {}),
    };
    const sources = Array.isArray(parsed?.sourceJids) && parsed.sourceJids.length > 0
        ? parsed.sourceJids.map((s) => String(s).trim()).filter(Boolean)
        : (parsed?.sourceJid ? [String(parsed.sourceJid).trim()] : [...DEFAULT_AUTO_RELAY_STATE.sourceJids]);

    const lastBySource = { ...(parsed?.lastRelayedBySource || {}) };
    const recentBySource = { ...(parsed?.recentIdsBySource || {}) };

    if (parsed?.sourceJid && parsed?.lastRelayedServerId && !lastBySource[parsed.sourceJid]) {
        lastBySource[parsed.sourceJid] = String(parsed.lastRelayedServerId);
    }
    if (parsed?.sourceJid && Array.isArray(parsed?.recentServerIds) && !recentBySource[parsed.sourceJid]) {
        recentBySource[parsed.sourceJid] = parsed.recentServerIds.slice(0, 100).map(String);
    }

    base.sourceJids = Array.from(new Set(sources));
    base.lastRelayedBySource = lastBySource;
    base.recentIdsBySource = recentBySource;
    delete base.sourceJid;
    delete base.lastRelayedServerId;
    delete base.recentServerIds;
    return base;
}

function loadAutoRelayState() {
    try {
        if (fs.existsSync(AUTO_RELAY_STATE_FILE)) {
            const parsed = JSON.parse(fs.readFileSync(AUTO_RELAY_STATE_FILE, 'utf8'));
            return normalizeAutoRelayState(parsed);
        }
    } catch (err) {
        console.error('[WA AUTO-RELAY LOAD ERR]', err?.message || err);
    }
    return normalizeAutoRelayState(DEFAULT_AUTO_RELAY_STATE);
}

let autoRelayState = loadAutoRelayState();
const autoRelayPending = [];
const autoRelayHourlyTimestamps = [];
let autoRelayTimer = null;
let autoRelayBusy = false;
let autoRelayLastError = null;
let newsletterSubTimer = null;
let reconnectTimer = null;
let reconnectAttempts = 0;

function saveAutoRelayState() {
    try {
        const tmpFile = `${AUTO_RELAY_STATE_FILE}.tmp`;
        fs.writeFileSync(tmpFile, JSON.stringify(autoRelayState, null, 2), 'utf8');
        fs.renameSync(tmpFile, AUTO_RELAY_STATE_FILE);
    } catch (err) {
        console.error('[WA AUTO-RELAY SAVE ERR]', err?.message || err);
    }
}
saveAutoRelayState();

function pruneHourlyTimestamps(now = Date.now()) {
    const cutoff = now - 3600_000;
    while (autoRelayHourlyTimestamps.length > 0 && autoRelayHourlyTimestamps[0] < cutoff) {
        autoRelayHourlyTimestamps.shift();
    }
}

function isServerIdAlreadyHandled(sourceJid, serverId) {
    if (!serverId) return false;
    const idStr = String(serverId);
    const recentList = autoRelayState.recentIdsBySource[sourceJid] || [];
    if (recentList.includes(idStr)) return true;
    const lastId = autoRelayState.lastRelayedBySource[sourceJid];
    const numCur = Number(idStr);
    const numLast = Number(lastId);
    if (Number.isFinite(numCur) && Number.isFinite(numLast) && numLast > 0 && numCur <= numLast) {
        return true;
    }
    return false;
}

function scheduleAutoRelayDrain(delayMs = null) {
    if (autoRelayTimer) {
        clearTimeout(autoRelayTimer);
        autoRelayTimer = null;
    }
    if (!autoRelayState.enabled || autoRelayPending.length === 0 || autoRelayBusy) {
        return;
    }
    const now = Date.now();
    const minGap = Math.max(30000, Number(autoRelayState.minIntervalMs) || 120000);
    const jitter = Math.max(0, Number(autoRelayState.jitterMs) || 60000);
    const elapsed = autoRelayState.lastRelayedAt > 0 ? (now - autoRelayState.lastRelayedAt) : minGap;
    let waitMs = delayMs !== null ? delayMs : (elapsed < minGap ? (minGap - elapsed) : 2000);
    if (delayMs === null && elapsed < minGap) {
        waitMs += Math.floor(Math.random() * jitter);
    } else if (delayMs === null && autoRelayState.lastRelayedAt > 0) {
        waitMs += Math.floor(Math.random() * Math.min(10000, jitter));
    }

    autoRelayTimer = setTimeout(() => {
        autoRelayTimer = null;
        drainAutoRelayQueue().catch((err) => {
            console.error('[WA AUTO-RELAY DRAIN ERR]', err?.message || err);
        });
    }, Math.max(1000, waitMs));
}

async function drainAutoRelayQueue() {
    if (autoRelayBusy || !autoRelayState.enabled || autoRelayPending.length === 0) {
        return;
    }
    if (!sock || connectionStatus !== 'connected') {
        scheduleAutoRelayDrain(10000);
        return;
    }

    const now = Date.now();
    pruneHourlyTimestamps(now);
    const maxPerHour = Math.max(1, Number(autoRelayState.maxPerHour) || 15);
    if (autoRelayHourlyTimestamps.length >= maxPerHour) {
        const waitUntil = Math.max(30000, (autoRelayHourlyTimestamps[0] + 3600_000) - now + 5000);
        console.log(`[WA AUTO-RELAY HOURLY CAP] ${autoRelayHourlyTimestamps.length}/${maxPerHour}, pausing ${Math.round(waitUntil / 1000)}s`);
        scheduleAutoRelayDrain(waitUntil);
        return;
    }

    const minGap = Math.max(30000, Number(autoRelayState.minIntervalMs) || 120000);
    if (autoRelayState.lastRelayedAt > 0 && (now - autoRelayState.lastRelayedAt) < minGap) {
        scheduleAutoRelayDrain();
        return;
    }

    // Always pick the newest sticker across pending items
    autoRelayPending.sort((a, b) => (b.t - a.t) || (Number(b.server_id || 0) - Number(a.server_id || 0)));
    const item = autoRelayPending.shift();
    if (!item) return;

    autoRelayBusy = true;
    try {
        const stickerBuffer = await downloadChannelMediaBuffer(item.decoded.sticker, 'sticker');
        const audioBuffer = item.decoded.hasAudio
            ? await downloadChannelMediaBuffer(item.decoded.audio, 'audio')
            : null;
        const stickerType = audioBuffer
            ? 'audio'
            : (item.decoded.sticker?.isAnimated ? 'animated' : 'static');

        const deliveredType = await enqueueDelivery(() => deliverStickerToJid(autoRelayState.targetJid, {
            stickerBuffer,
            audioBuffer,
            stickerType,
            packName: autoRelayState.packName,
            authorName: autoRelayState.authorName,
            emojis: ['🎧'],
            packId: `com.yume.sticker.auto.${item.server_id || Date.now()}`,
        }));

        const sentAt = Date.now();
        autoRelayHourlyTimestamps.push(sentAt);
        autoRelayState.lastRelayedAt = sentAt;
        if (item.server_id) {
            const src = item.sourceJid;
            const idStr = String(item.server_id);
            autoRelayState.lastRelayedBySource[src] = idStr;
            const prev = autoRelayState.recentIdsBySource[src] || [];
            autoRelayState.recentIdsBySource[src] = [idStr, ...prev.filter((x) => x !== idStr)].slice(0, 100);
        }
        autoRelayLastError = null;
        saveAutoRelayState();
        console.log(`[WA AUTO-RELAY SENT] source=${item.sourceJid} server_id=${item.server_id} type=${deliveredType} -> ${autoRelayState.targetJid} (hourly=${autoRelayHourlyTimestamps.length}/${maxPerHour}, pending=${autoRelayPending.length})`);
    } catch (err) {
        autoRelayLastError = err?.message || String(err);
        console.error('[WA AUTO-RELAY ERROR]', item.sourceJid, item.server_id, autoRelayLastError);
    } finally {
        autoRelayBusy = false;
        if (autoRelayPending.length > 0) {
            const nextGap = minGap + Math.floor(Math.random() * Math.max(0, Number(autoRelayState.jitterMs) || 60000));
            scheduleAutoRelayDrain(nextGap);
        }
    }
}

function recordCapturedNewsletterMessage(from, serverId, t, decoded) {
    const entry = {
        sourceJid: from,
        server_id: serverId || null,
        t: t || Math.floor(Date.now() / 1000),
        decoded,
    };
    const list = recentNewsletterMessages.get(from) || [];
    const filtered = list.filter((x) => x.server_id !== entry.server_id);
    filtered.unshift(entry);
    recentNewsletterMessages.set(from, filtered.slice(0, 30));

    if (autoRelayState.enabled && autoRelayState.sourceJids.includes(from) && decoded?.hasSticker) {
        if (isServerIdAlreadyHandled(from, entry.server_id)) {
            console.log('[WA AUTO-RELAY SKIP DUP]', from, entry.server_id);
            return;
        }
        if (autoRelayState.latestOnlyPerSource !== false) {
            for (let i = autoRelayPending.length - 1; i >= 0; i -= 1) {
                if (autoRelayPending[i].sourceJid === from) {
                    autoRelayPending.splice(i, 1);
                }
            }
        } else if (autoRelayPending.length >= MAX_AUTO_RELAY_PENDING) {
            autoRelayPending.shift();
        }
        autoRelayPending.push(entry);
        console.log('[WA AUTO-RELAY QUEUED]', from, entry.server_id, `pending=${autoRelayPending.length}`);
        scheduleAutoRelayDrain();
    }
}

async function refreshAutoRelaySubscription() {
    if (!sock || connectionStatus !== 'connected' || !autoRelayState.enabled) {
        return;
    }
    for (const srcJid of autoRelayState.sourceJids) {
        try {
            await sock.newsletterFollow(srcJid).catch(() => {});
            await sock.subscribeNewsletterUpdates(srcJid);
        } catch (err) {
            console.error('[WA NL SUB RENEW ERR]', srcJid, err?.message || err);
        }
    }
}

function startNewsletterSubscriptionKeeper() {
    stopNewsletterSubscriptionKeeper();
    refreshAutoRelaySubscription();
    newsletterSubTimer = setInterval(() => {
        refreshAutoRelaySubscription();
    }, 60000);
}

function stopNewsletterSubscriptionKeeper() {
    if (newsletterSubTimer) {
        clearInterval(newsletterSubTimer);
        newsletterSubTimer = null;
    }
}

function scheduleReconnect() {
    if (reconnectTimer || !fs.existsSync(path.join(SESSION_DIR, 'creds.json'))) {
        return;
    }
    const delayMs = Math.min(30000, 3000 * Math.pow(1.5, Math.min(reconnectAttempts, 6)));
    reconnectAttempts += 1;
    console.log(`[WA RECONNECT] scheduling in ${Math.round(delayMs)}ms (attempt ${reconnectAttempts})`);
    reconnectTimer = setTimeout(() => {
        reconnectTimer = null;
        if (connectionStatus !== 'connected' && connectionStatus !== 'logged_out') {
            ensureSocket().catch((err) => {
                console.error('[WA RECONNECT ERR]', err?.message || err);
                scheduleReconnect();
            });
        }
    }, delayMs);
}

function clearReconnectTimer() {
    if (reconnectTimer) {
        clearTimeout(reconnectTimer);
        reconnectTimer = null;
    }
    reconnectAttempts = 0;
}

const MIN_SEND_DELAY_MS = 1500;
const MAX_SEND_JITTER_MS = 1000;
const MAX_QUEUE_DEPTH = 25;
let queuedDeliveries = 0;
let lastDeliveryAt = 0;
let deliveryChain = Promise.resolve();

function enqueueDelivery(taskFn) {
    if (queuedDeliveries >= MAX_QUEUE_DEPTH) {
        const err = new Error('Antrean kirim WhatsApp sedang padat. Coba lagi sebentar atau pakai tombol Ambil di WA.');
        err.statusCode = 429;
        return Promise.reject(err);
    }

    queuedDeliveries += 1;
    const run = async () => {
        try {
            const elapsed = Date.now() - lastDeliveryAt;
            const targetGap = MIN_SEND_DELAY_MS + Math.floor(Math.random() * MAX_SEND_JITTER_MS);
            if (lastDeliveryAt > 0 && elapsed < targetGap) {
                await new Promise((resolve) => setTimeout(resolve, targetGap - elapsed));
            }
            return await taskFn();
        } finally {
            lastDeliveryAt = Date.now();
            queuedDeliveries = Math.max(0, queuedDeliveries - 1);
        }
    };

    const next = deliveryChain.then(run, run);
    deliveryChain = next.catch(() => {});
    return next;
}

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
    const cleanAuthor = String(authorName || '').trim() || 'https://sticker.yume.tech';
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
            await enqueueDelivery(() => deliverStickerToJid(remoteJid, {
                stickerBuffer,
                audioBuffer,
                stickerType: data.sticker_type,
                packName: data.pack_name,
                authorName: data.author_name,
                emojis: data.emojis,
                packId: data.share_code || `com.yume.sticker.${data.sticker_id || '1'}`,
                quotedMsg: m,
            }));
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

        sock.ws.on('CB:message', (stanza) => {
            const from = stanza?.attrs?.from;
            if (!from || !from.endsWith('@newsletter')) return;
            const pt = findPlaintextNode(stanza);
            const childTags = Array.isArray(stanza?.content) ? stanza.content.map((c) => c?.tag) : [];
            if (pt) {
                try {
                    const buf = typeof pt === 'string' ? Buffer.from(pt, 'binary') : Buffer.from(pt);
                    const decoded = decodeChannelStickerPayload(buf);
                    const serverId = stanza?.attrs?.server_id || stanza?.attrs?.id || null;
                    const ts = stanza?.attrs?.t ? Number(stanza.attrs.t) : Math.floor(Date.now() / 1000);
                    console.log('[WA NL MSG CAPTURED]', from, serverId, JSON.stringify({ hasSticker: decoded?.hasSticker, hasAudio: decoded?.hasAudio, fields: decoded?.fieldNos }));
                    recordCapturedNewsletterMessage(from, serverId, ts, decoded);
                } catch (e) {
                    console.error('[WA NL MSG DECODE ERR]', e?.message || e);
                }
            } else {
                console.log('[WA NL MSG NO PT]', from, stanza?.attrs?.id, JSON.stringify(childTags));
            }
        });
        sock.ws.on('CB:notification', (stanza) => {
            if (stanza?.attrs?.type !== 'newsletter') return;
            const from = stanza?.attrs?.from;
            const children = Array.isArray(stanza?.content) ? stanza.content : [];
            for (const child of children) {
                if (child?.tag === 'message') {
                    const pt = findPlaintextNode(child);
                    if (pt) {
                        try {
                            const buf = typeof pt === 'string' ? Buffer.from(pt, 'binary') : Buffer.from(pt);
                            const decoded = decodeChannelStickerPayload(buf);
                            const serverId = child?.attrs?.server_id || child?.attrs?.message_id || null;
                            const ts = child?.attrs?.t ? Number(child.attrs.t) : Math.floor(Date.now() / 1000);
                            console.log('[WA NL CAPTURED]', from, serverId, JSON.stringify({ hasSticker: decoded?.hasSticker, hasAudio: decoded?.hasAudio, fields: decoded?.fieldNos }));
                            recordCapturedNewsletterMessage(from, serverId, ts, decoded);
                        } catch (e) {
                            console.error('[WA NL DECODE ERR]', e?.message || e);
                        }
                    }
                }
            }
        });
        sock.ws.on('CB:iq', (stanza) => {
            if (stanza?.attrs?.from?.endsWith('@newsletter') || stanza?.attrs?.type === 'error') {
                console.log('[WA IQ]', JSON.stringify(stanza?.attrs || {}), JSON.stringify((stanza?.content || []).map((c) => ({ tag: c?.tag, attrs: c?.attrs }))));
            }
        });
        sock.ws.on('CB:ack,class:message', (stanza) => {
            if (stanza?.attrs?.error || stanza?.attrs?.from?.endsWith('@newsletter')) {
                console.log('[WA ACK]', JSON.stringify(stanza.attrs));
            }
        });

        sock.ev.on('messages.upsert', async ({ messages, type }) => {
            if (!Array.isArray(messages)) return;
            for (const msg of messages) {
                if (msg?.key?.remoteJid?.endsWith('@newsletter')) {
                    console.log('[NEWSLETTER UPSERT]', type, msg.key.remoteJid, msg.key.id, JSON.stringify(Object.keys(msg.message || {})));
                }
                if (type === 'notify') {
                    await handleIncomingMessage(msg);
                }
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
                clearReconnectTimer();
                startNewsletterSubscriptionKeeper();
                scheduleAutoRelayDrain(3000);
            } else if (connection === 'close') {
                stopNewsletterSubscriptionKeeper();
                const statusCode = lastDisconnect?.error?.output?.statusCode;
                const loggedOut = statusCode === DisconnectReason?.loggedOut;
                connectionStatus = loggedOut ? 'logged_out' : 'disconnected';
                connectedUser = null;
                sock = null;
                if (loggedOut && fs.existsSync(SESSION_DIR)) {
                    fs.rmSync(SESSION_DIR, { recursive: true, force: true });
                } else if (!loggedOut) {
                    scheduleReconnect();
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
    pruneHourlyTimestamps();
    res.json({
        ok: true,
        status: connectionStatus,
        user: connectedUser,
        audioStickerProto: protoPatched,
        queuedDeliveries,
        autoRelay: {
            enabled: autoRelayState.enabled,
            sourceJids: autoRelayState.sourceJids,
            targetJid: autoRelayState.targetJid,
            pending: autoRelayPending.length,
            sentLastHour: autoRelayHourlyTimestamps.length,
            maxPerHour: autoRelayState.maxPerHour,
            minIntervalMs: autoRelayState.minIntervalMs,
            jitterMs: autoRelayState.jitterMs,
            lastRelayedBySource: autoRelayState.lastRelayedBySource,
        },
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

function extractChannelInviteCode(raw) {
    const str = String(raw || '').trim();
    const urlMatch = str.match(/whatsapp\.com\/channel\/([A-Za-z0-9_-]+)/i);
    if (urlMatch) return urlMatch[1];
    const codeMatch = str.match(/^([A-Za-z0-9_-]{8,})$/);
    return codeMatch ? codeMatch[1] : null;
}

async function resolveChannelTarget(raw) {
    const str = String(raw || '').trim();
    if (str.endsWith('@newsletter')) {
        return { jid: str, meta: await sock.newsletterMetadata('jid', str).catch(() => null) };
    }
    const code = extractChannelInviteCode(str);
    if (!code) {
        throw new Error('Invite atau JID saluran tidak valid.');
    }
    const meta = await sock.newsletterMetadata('invite', code);
    if (!meta?.id) {
        throw new Error('Saluran WhatsApp tidak ditemukan.');
    }
    const jidMeta = await sock.newsletterMetadata('jid', meta.id).catch(() => null);
    return { jid: meta.id, meta: jidMeta || meta };
}

function walkProtoUnknownFields(buf) {
    const fields = [];
    const reader = protobuf.Reader.create(buf);
    while (reader.pos < reader.len) {
        const tag = reader.uint32();
        const fieldNo = tag >>> 3;
        const wireType = tag & 7;
        if (wireType === 0) {
            fields.push({ fieldNo, wireType, val: Number(reader.uint64()) });
        } else if (wireType === 1) {
            fields.push({ fieldNo, wireType, bytesLen: 8 });
            reader.fixed64();
        } else if (wireType === 2) {
            const bytes = Buffer.from(reader.bytes());
            fields.push({ fieldNo, wireType, bytes });
        } else if (wireType === 5) {
            fields.push({ fieldNo, wireType, bytesLen: 4 });
            reader.fixed32();
        } else {
            break;
        }
    }
    return fields;
}

function findPlaintextNode(node) {
    if (!node || typeof node !== 'object') return null;
    if (node.tag === 'plaintext' && node.content) return node.content;
    if (Array.isArray(node.content)) {
        for (const child of node.content) {
            const found = findPlaintextNode(child);
            if (found) return found;
        }
    }
    return null;
}

function decodeChannelStickerPayload(rawBytes) {
    if (!rawBytes || !baileysMod?.proto) return null;
    const { proto } = baileysMod;
    const buf = Buffer.isBuffer(rawBytes) ? rawBytes : Buffer.from(rawBytes);
    const topFields = walkProtoUnknownFields(buf);
    const decoded = proto.Message.decode(buf);

    let stickerMsg = decoded?.stickerMessage || null;
    let audioMsg = null;

    if (!stickerMsg) {
        const f134 = topFields.find((f) => f.fieldNo === 134 && f.bytes);
        if (f134) {
            const inner1 = walkProtoUnknownFields(f134.bytes).find((f) => f.fieldNo === 1 && f.bytes);
            if (inner1) {
                const f26 = walkProtoUnknownFields(inner1.bytes).find((f) => f.fieldNo === 26 && f.bytes);
                if (f26) {
                    try {
                        stickerMsg = proto.Message.StickerMessage.decode(f26.bytes);
                    } catch {}
                    const subAudio = walkProtoUnknownFields(f26.bytes).find((f) => f.fieldNo === 26 && f.bytes);
                    if (subAudio) {
                        try {
                            audioMsg = proto.Message.AudioMessage.decode(subAudio.bytes);
                        } catch {}
                    }
                }
            }
        }
    }

    if (stickerMsg && !audioMsg) {
        const f26Top = topFields.find((f) => f.fieldNo === 26 && f.bytes);
        if (f26Top) {
            const subAudio = walkProtoUnknownFields(f26Top.bytes).find((f) => f.fieldNo === 26 && f.bytes);
            if (subAudio) {
                try {
                    audioMsg = proto.Message.AudioMessage.decode(subAudio.bytes);
                } catch {}
            }
        }
    }

    return {
        fieldNos: topFields.map((f) => f.fieldNo),
        hasSticker: Boolean(stickerMsg),
        hasAudio: Boolean(audioMsg),
        sticker: stickerMsg ? {
            directPath: stickerMsg.directPath || null,
            url: stickerMsg.url || null,
            mimetype: stickerMsg.mimetype || null,
            isAnimated: Boolean(stickerMsg.isAnimated),
            hasMediaKey: Boolean(stickerMsg.mediaKey && stickerMsg.mediaKey.length > 0),
            mediaKeyB64: stickerMsg.mediaKey ? Buffer.from(stickerMsg.mediaKey).toString('base64') : null,
            fileLength: stickerMsg.fileLength ? Number(stickerMsg.fileLength) : null,
        } : null,
        audio: audioMsg ? {
            directPath: audioMsg.directPath || null,
            url: audioMsg.url || null,
            mimetype: audioMsg.mimetype || null,
            seconds: audioMsg.seconds ? Number(audioMsg.seconds) : null,
            hasMediaKey: Boolean(audioMsg.mediaKey && audioMsg.mediaKey.length > 0),
            mediaKeyB64: audioMsg.mediaKey ? Buffer.from(audioMsg.mediaKey).toString('base64') : null,
            fileLength: audioMsg.fileLength ? Number(audioMsg.fileLength) : null,
        } : null,
        rawMsgKeys: Object.keys(decoded || {}).filter((k) => decoded[k] != null),
    };
}

async function downloadChannelMediaBuffer(mediaInfo, mediaType) {
    if (!mediaInfo) return null;
    if (mediaInfo.hasMediaKey && mediaInfo.mediaKeyB64 && baileysMod?.downloadContentFromMessage) {
        const stream = await baileysMod.downloadContentFromMessage(
            {
                mediaKey: Buffer.from(mediaInfo.mediaKeyB64, 'base64'),
                directPath: mediaInfo.directPath,
                url: mediaInfo.url,
            },
            mediaType
        );
        const chunks = [];
        for await (const chunk of stream) {
            chunks.push(chunk);
        }
        return Buffer.concat(chunks);
    }

    const downloadUrl = mediaInfo.url || (mediaInfo.directPath ? `https://mmg.whatsapp.net${mediaInfo.directPath}` : null);
    if (!downloadUrl) {
        throw new Error(`URL media ${mediaType} tidak tersedia.`);
    }
    const resp = await fetch(downloadUrl);
    if (!resp.ok) {
        throw new Error(`Gagal mengunduh media ${mediaType} (${resp.status}).`);
    }
    return Buffer.from(await resp.arrayBuffer());
}

app.get('/auto-relay', (_req, res) => {
    pruneHourlyTimestamps();
    res.json({
        ok: true,
        state: autoRelayState,
        pending: autoRelayPending.length,
        pendingItems: autoRelayPending.map((i) => ({ sourceJid: i.sourceJid, server_id: i.server_id, t: i.t })),
        sentLastHour: autoRelayHourlyTimestamps.length,
        busy: autoRelayBusy,
        lastError: autoRelayLastError,
    });
});

app.post('/auto-relay', async (req, res) => {
    const body = req.body || {};
    if (typeof body.enabled === 'boolean') {
        autoRelayState.enabled = body.enabled;
    }
    if (Array.isArray(body.sources)) {
        const resolvedList = [];
        for (const src of body.sources) {
            try {
                const resolved = await resolveChannelTarget(String(src).trim());
                resolvedList.push(resolved.jid);
            } catch (err) {
                return res.status(422).json({ message: err?.message || `Saluran sumber tidak valid: ${src}` });
            }
        }
        autoRelayState.sourceJids = Array.from(new Set(resolvedList));
    } else if (typeof body.add_source === 'string' && body.add_source.trim()) {
        try {
            const resolved = await resolveChannelTarget(body.add_source.trim());
            autoRelayState.sourceJids = Array.from(new Set([...autoRelayState.sourceJids, resolved.jid]));
        } catch (err) {
            return res.status(422).json({ message: err?.message || 'Saluran sumber tidak valid.' });
        }
    }
    if (typeof body.target === 'string' && body.target.trim()) {
        try {
            const resolved = await resolveChannelTarget(body.target.trim());
            autoRelayState.targetJid = resolved.jid;
        } catch (err) {
            return res.status(422).json({ message: err?.message || 'Saluran tujuan tidak valid.' });
        }
    }
    if (body.min_interval_ms !== undefined) {
        autoRelayState.minIntervalMs = Math.max(30000, Number(body.min_interval_ms) || 120000);
    }
    if (body.jitter_ms !== undefined) {
        autoRelayState.jitterMs = Math.max(0, Math.min(120000, Number(body.jitter_ms) || 0));
    }
    if (body.max_per_hour !== undefined) {
        autoRelayState.maxPerHour = Math.max(1, Math.min(30, Number(body.max_per_hour) || 15));
    }
    if (typeof body.latest_only_per_source === 'boolean') {
        autoRelayState.latestOnlyPerSource = body.latest_only_per_source;
    }
    if (typeof body.pack_name === 'string' && body.pack_name.trim()) {
        autoRelayState.packName = body.pack_name.trim().slice(0, 80);
    }
    if (typeof body.author_name === 'string' && body.author_name.trim()) {
        autoRelayState.authorName = body.author_name.trim().slice(0, 80);
    }
    saveAutoRelayState();
    if (autoRelayState.enabled && connectionStatus === 'connected') {
        startNewsletterSubscriptionKeeper();
        scheduleAutoRelayDrain();
    } else if (!autoRelayState.enabled) {
        stopNewsletterSubscriptionKeeper();
    }
    pruneHourlyTimestamps();
    return res.json({
        ok: true,
        state: autoRelayState,
        pending: autoRelayPending.length,
        sentLastHour: autoRelayHourlyTimestamps.length,
    });
});

app.get('/channel-info', async (req, res) => {
    const invite = String(req.query?.invite || '').trim();
    if (!extractChannelInviteCode(invite) && !invite.endsWith('@newsletter')) {
        return res.status(422).json({ message: 'Invite saluran tidak valid.' });
    }
    if (!sock || connectionStatus !== 'connected') {
        return res.status(503).json({ message: 'WhatsApp belum terhubung.', status: connectionStatus });
    }
    try {
        const { meta } = await resolveChannelTarget(invite);
        return res.json({ ok: true, channel: meta });
    } catch (error) {
        return res.status(500).json({ message: error?.message || 'Gagal membaca info saluran.' });
    }
});

app.post('/channel-follow', async (req, res) => {
    const target = String(req.body?.invite || req.body?.jid || '').trim();
    if (!target) {
        return res.status(422).json({ message: 'Invite atau JID saluran wajib diisi.' });
    }
    if (!sock || connectionStatus !== 'connected') {
        return res.status(503).json({ message: 'WhatsApp belum terhubung.', status: connectionStatus });
    }
    try {
        const { jid, meta } = await resolveChannelTarget(target);
        const followResult = await sock.newsletterFollow(jid);
        const updatedMeta = await sock.newsletterMetadata('jid', jid).catch(() => meta);
        return res.json({ ok: true, jid, followResult, channel: updatedMeta });
    } catch (error) {
        return res.status(500).json({ message: error?.message || 'Gagal mengikuti saluran.' });
    }
});

app.get('/channel-messages', async (req, res) => {
    const target = String(req.query?.invite || req.query?.jid || '').trim();
    const count = Math.max(1, Math.min(30, Number(req.query?.count || 15)));
    if (!target) {
        return res.status(422).json({ message: 'Invite atau JID saluran wajib diisi.' });
    }
    if (!sock || connectionStatus !== 'connected') {
        return res.status(503).json({ message: 'WhatsApp belum terhubung.', status: connectionStatus });
    }
    try {
        const { jid } = await resolveChannelTarget(target);
        await sock.subscribeNewsletterUpdates(jid).catch(() => {});
        let messages = [];
        try {
            const since = req.query?.since !== undefined ? Number(req.query.since) : undefined;
            const attrs = { count: String(count) };
            if (since !== undefined && !Number.isNaN(since)) attrs.since = String(since);
            const iq = await sock.query({
                tag: 'iq',
                attrs: { type: 'get', xmlns: 'newsletter', to: jid },
                content: [{ tag: 'message_updates', attrs }],
            }, 4000);
            const updatesNode = Array.isArray(iq?.content)
                ? iq.content.find((n) => n?.tag === 'message_updates')
                : null;
            const msgNodes = Array.isArray(updatesNode?.content)
                ? updatesNode.content.filter((n) => n?.tag === 'message')
                : [];
            messages = msgNodes.map((node) => {
                const pt = findPlaintextNode(node);
                return {
                    server_id: node?.attrs?.server_id || null,
                    t: node?.attrs?.t ? Number(node.attrs.t) : null,
                    type: node?.attrs?.type || null,
                    decoded: pt ? decodeChannelStickerPayload(pt) : null,
                };
            });
        } catch {
            messages = (recentNewsletterMessages.get(jid) || []).slice(0, count);
        }

        return res.json({ ok: true, jid, total: messages.length, source: messages.length ? 'captured_or_iq' : 'empty', messages });
    } catch (error) {
        return res.status(500).json({ message: error?.message || 'Gagal mengambil pesan saluran.' });
    }
});

app.post('/channel-relay-latest', async (req, res) => {
    const source = String(req.body?.source || '').trim();
    const target = String(req.body?.target || '').trim();
    const followFirst = req.body?.follow !== false;
    const packName = String(req.body?.pack_name || 'Stiker Suara').trim() || 'Stiker Suara';
    const authorName = String(req.body?.author_name || 'https://sticker.yume.tech').trim() || 'https://sticker.yume.tech';
    const count = Math.max(1, Math.min(30, Number(req.body?.count || 20)));

    if (!source || !target) {
        return res.status(422).json({ message: 'Saluran sumber dan tujuan wajib diisi.' });
    }
    if (!sock || connectionStatus !== 'connected') {
        return res.status(503).json({ message: 'WhatsApp belum terhubung.', status: connectionStatus });
    }

    try {
        const { jid: sourceJid } = await resolveChannelTarget(source);
        const { jid: targetJid } = await resolveChannelTarget(target);

        if (followFirst) {
            await sock.newsletterFollow(sourceJid).catch(() => {});
        }

        await sock.subscribeNewsletterUpdates(sourceJid).catch(() => {});
        let parsed = [];
        try {
            const iq = await sock.query({
                tag: 'iq',
                attrs: { type: 'get', xmlns: 'newsletter', to: sourceJid },
                content: [{ tag: 'message_updates', attrs: { count: String(count) } }],
            }, 4000);
            const updatesNode = Array.isArray(iq?.content)
                ? iq.content.find((n) => n?.tag === 'message_updates')
                : null;
            const msgNodes = Array.isArray(updatesNode?.content)
                ? updatesNode.content.filter((n) => n?.tag === 'message')
                : [];
            parsed = msgNodes.map((node) => {
                const pt = findPlaintextNode(node);
                const decoded = pt ? decodeChannelStickerPayload(pt) : null;
                return {
                    server_id: node?.attrs?.server_id || null,
                    t: node?.attrs?.t ? Number(node.attrs.t) : 0,
                    decoded,
                };
            });
        } catch {
            parsed = recentNewsletterMessages.get(sourceJid) || [];
        }

        const candidates = parsed
            .filter((item) => item.decoded?.hasSticker)
            .sort((a, b) => (b.t - a.t) || (Number(b.server_id || 0) - Number(a.server_id || 0)));

        if (candidates.length === 0) {
            return res.status(404).json({ message: 'Tidak ada stiker ditemukan di pesan terbaru saluran sumber.' });
        }

        const picked = candidates[0];
        const stickerBuffer = await downloadChannelMediaBuffer(picked.decoded.sticker, 'sticker');
        const audioBuffer = picked.decoded.hasAudio
            ? await downloadChannelMediaBuffer(picked.decoded.audio, 'audio')
            : null;

        const stickerType = audioBuffer
            ? 'audio'
            : (picked.decoded.sticker?.isAnimated ? 'animated' : 'static');

        const deliveredType = await enqueueDelivery(() => deliverStickerToJid(targetJid, {
            stickerBuffer,
            audioBuffer,
            stickerType,
            packName,
            authorName,
            emojis: ['🎧'],
            packId: `com.yume.sticker.relay.${picked.server_id || Date.now()}`,
        }));

        return res.json({
            ok: true,
            sourceJid,
            targetJid,
            server_id: picked.server_id,
            t: picked.t,
            hasAudio: Boolean(audioBuffer),
            stickerBytes: stickerBuffer?.length || 0,
            audioBytes: audioBuffer?.length || 0,
            deliveredType,
        });
    } catch (error) {
        return res.status(error?.statusCode || 500).json({
            message: error?.message || 'Gagal mengambil dan meneruskan stiker saluran.',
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
        sticker_id: stickerId,
        pack_name: packName,
        author_name: authorName,
        emojis,
        async: isAsync = false,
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

        const sendJob = () => deliverStickerToJid(jid, {
            stickerBuffer,
            audioBuffer,
            stickerType,
            packName,
            authorName,
            emojis,
            packId: stickerId ? `com.yume.sticker.${stickerId}` : undefined,
        });

        if (isAsync) {
            enqueueDelivery(sendJob).catch((err) => {
                console.error('[WA Async Delivery Error]', jid, err?.message || err);
            });
            return res.status(202).json({
                ok: true,
                queued: true,
                jid,
                queuedDeliveries,
            });
        }

        const deliveredType = await enqueueDelivery(sendJob);

        return res.json({
            ok: true,
            jid,
            sticker_type: deliveredType,
        });
    } catch (error) {
        return res.status(error?.statusCode || 500).json({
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
