import QRCode from 'qrcode';

document.querySelectorAll('[data-qr-value]').forEach(async (canvas) => {
    try {
        await QRCode.toCanvas(canvas, canvas.dataset.qrValue, {
            width: Number(canvas.dataset.qrSize || 112),
            margin: 1,
            color: { dark: '#4a0614', light: '#fffdf8' },
            errorCorrectionLevel: 'M',
        });
    } catch {
        canvas.hidden = true;
    }
});
