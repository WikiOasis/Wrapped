import wordmarkInk from '../images/wordmark-ink.svg';

/**
 * Draws the share card to a 1080x1350 PNG (a 4:5 post) entirely in the
 * browser, mirroring the card on the last slide. Nothing is uploaded.
 */
export async function renderShareCard(share, year) {
    const W = 1080;
    const H = 1350;
    const canvas = document.createElement('canvas');
    canvas.width = W;
    canvas.height = H;
    const ctx = canvas.getContext('2d');

    await document.fonts?.ready;
    const font = (weight, size) => `${weight} ${size}px "Hanken Grotesk", system-ui, sans-serif`;

    // Background with the teal glow from the slide.
    ctx.fillStyle = '#141c1b';
    ctx.fillRect(0, 0, W, H);
    const glow = ctx.createRadialGradient(W / 2, H * 0.42, 0, W / 2, H * 0.42, 820);
    glow.addColorStop(0, 'rgba(15,181,162,0.24)');
    glow.addColorStop(0.68, 'rgba(15,181,162,0)');
    ctx.fillStyle = glow;
    ctx.fillRect(0, 0, W, H);

    // Card.
    const pad = 84;
    const cardX = pad;
    const cardY = 170;
    const cardW = W - pad * 2;
    const inner = 64;
    const cardH = 980;
    ctx.fillStyle = '#fffdf8';
    roundRect(ctx, cardX, cardY, cardW, cardH, 88);
    ctx.fill();

    const logo = await loadImage(wordmarkInk);
    ctx.drawImage(logo, cardX + inner, cardY + 72, 240, 44);

    ctx.fillStyle = '#141c1b';
    ctx.font = font(800, 100);
    ctx.fillText(fit(ctx, share.name, cardW - inner * 2), cardX + inner, cardY + 260);

    ctx.fillStyle = '#4a5a57';
    ctx.font = font(600, 46);
    const taglineLines = wrap(ctx, share.tagline, cardW - inner * 2).slice(0, 2);
    taglineLines.forEach((line, i) => ctx.fillText(line, cardX + inner, cardY + 336 + i * 58));

    // 2x2 stat tiles.
    const gridY = cardY + 336 + taglineLines.length * 58 + 40;
    const gap = 30;
    const tileW = (cardW - inner * 2 - gap) / 2;
    const tileH = (cardY + cardH - inner - gridY - gap) / 2;
    share.stats.forEach((stat, i) => {
        const x = cardX + inner + (i % 2) * (tileW + gap);
        const y = gridY + Math.floor(i / 2) * (tileH + gap);
        ctx.fillStyle = '#f3f0ea';
        roundRect(ctx, x, y, tileW, tileH, 48);
        ctx.fill();
        ctx.fillStyle = '#017a6d';
        ctx.font = font(800, 84);
        ctx.fillText(stat.value, x + 42, y + 112);
        ctx.fillStyle = '#4a5a57';
        ctx.font = font(600, 38);
        ctx.fillText(stat.label, x + 42, y + 172);
    });

    // Footer.
    ctx.fillStyle = '#a9b8b5';
    ctx.font = font(600, 36);
    ctx.textAlign = 'center';
    ctx.fillText(`WikiOasis Wrapped ${year} · ${window.location.host}`, W / 2, H - 80);

    return new Promise((resolve) => canvas.toBlob(resolve, 'image/png'));
}

/**
 * Share via the native share sheet when it accepts files, otherwise
 * download the PNG. Returns what happened so the UI can say so.
 */
export async function shareCard(share, year) {
    const blob = await renderShareCard(share, year);
    const file = new File([blob], `wikioasis-wrapped-${year}.png`, { type: 'image/png' });
    const text = `My ${year} on WikiOasis, wrapped.`;

    if (navigator.canShare?.({ files: [file] })) {
        try {
            await navigator.share({ files: [file], title: `WikiOasis Wrapped ${year}`, text });
            return 'shared';
        } catch (e) {
            if (e.name === 'AbortError') return 'cancelled';
        }
    }

    const url = URL.createObjectURL(blob);
    const a = Object.assign(document.createElement('a'), { href: url, download: file.name });
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 1000);
    return 'downloaded';
}

function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y);
    ctx.arcTo(x + w, y, x + w, y + h, r);
    ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r);
    ctx.arcTo(x, y, x + w, y, r);
    ctx.closePath();
}

function wrap(ctx, text, maxWidth) {
    const lines = [];
    let line = '';
    for (const word of text.split(' ')) {
        const attempt = line ? `${line} ${word}` : word;
        if (ctx.measureText(attempt).width > maxWidth && line) {
            lines.push(line);
            line = word;
        } else {
            line = attempt;
        }
    }
    if (line) lines.push(line);
    return lines;
}

function fit(ctx, text, maxWidth) {
    if (ctx.measureText(text).width <= maxWidth) return text;
    let t = text;
    while (t.length > 1 && ctx.measureText(`${t}…`).width > maxWidth) t = t.slice(0, -1);
    return `${t}…`;
}

function loadImage(src) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        img.onload = () => resolve(img);
        img.onerror = reject;
        img.src = src;
    });
}
