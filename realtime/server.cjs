require('dotenv').config({ path: require('path').join(__dirname, '..', '.env') });

const http = require('http');
const crypto = require('crypto');
const { Server } = require('socket.io');

const port = Number(process.env.REALTIME_PORT || 3000);
const key = process.env.REALTIME_KEY;
const origins = (process.env.REALTIME_ORIGINS || '')
    .split(',')
    .map((s) => s.trim())
    .filter(Boolean);

if (!key) {
    console.error('REALTIME_KEY belum diisi di .env');
    process.exit(1);
}

function kunciBenar(dikirim) {
    const a = Buffer.from(String(dikirim || ''));
    const b = Buffer.from(key);
    return a.length === b.length && crypto.timingSafeEqual(a, b);
}

const server = http.createServer((req, res) => {
    if (req.method === 'POST' && req.url === '/notify') {
        req.resume();

        if (!kunciBenar(req.headers['x-realtime-key'])) {
            console.log('Kabar DITOLAK: kunci tidak cocok');
            res.writeHead(403);
            return res.end();
        }

        console.log('Kabar dari Laravel diterima, menyiarkan ke dashboard');
        siarkan();
        res.writeHead(204);
        return res.end();
    }

    res.writeHead(404);
    res.end();
});

const io = new Server(server, { cors: { origin: origins } });

let timer = null;
function siarkan() {
    clearTimeout(timer);
    timer = setTimeout(() => io.emit('stok-berubah'), 200);
}

io.on('connection', (socket) => {
    console.log('Dashboard terhubung:', socket.id);
    socket.on('disconnect', () => console.log('Dashboard terputus:', socket.id));
});

server.listen(port, () => console.log(`Server Socket.io berjalan di port ${port}`));