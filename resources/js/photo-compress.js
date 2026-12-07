/**
 * Kecilkan foto di browser sebelum diunggah. Foto kamera HP biasanya 3–5 MB, padahal server
 * menerima maksimal 2 MB per foto; hasil di sini sekitar 300–500 KB dan lebih ringan di sinyal lemah.
 *
 * Markup contract: <input type="file" data-compress>. Validasi server tetap berlaku.
 */

const MAX_SIDE_PX = 1600;
const JPEG_QUALITY = 0.8;

async function shrinkPhoto(file) {
    if (!file.type.startsWith('image/')) {
        return file;
    }

    const bitmap = await createImageBitmap(file);
    const scale = Math.min(1, MAX_SIDE_PX / Math.max(bitmap.width, bitmap.height));
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * scale);
    canvas.height = Math.round(bitmap.height * scale);

    const context = canvas.getContext('2d');
    // PNG transparan jadi putih, bukan hitam, saat diubah ke JPEG.
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close();

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', JPEG_QUALITY));
    if (!blob || blob.size >= file.size) {
        return file;
    }

    return new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg', lastModified: file.lastModified });
}

function initPhotoInput(input) {
    input.addEventListener('change', async () => {
        const files = [...input.files];
        const submit = input.form?.querySelector('button:not([type="button"])');
        if (files.length === 0) {
            return;
        }

        // Tahan tombol kirim selama foto diproses agar yang terkirim foto yang sudah kecil.
        if (submit) {
            submit.disabled = true;
        }

        try {
            const transfer = new DataTransfer();
            // Satu per satu: HP murah bisa kehabisan memori bila beberapa foto 12 MP diproses sekaligus.
            for (const file of files) {
                transfer.items.add(await shrinkPhoto(file).catch(() => file));
            }
            input.files = transfer.files;
        } finally {
            if (submit) {
                submit.disabled = false;
            }
        }
    });
}

export function initPhotoCompression() {
    if (typeof DataTransfer === 'undefined' || typeof createImageBitmap === 'undefined') {
        return;
    }

    try {
        new DataTransfer();
    } catch {
        // Browser lama tidak bisa membuat DataTransfer sendiri: kirim foto apa adanya.
        return;
    }

    document.querySelectorAll('input[type="file"][data-compress]').forEach(initPhotoInput);
}
