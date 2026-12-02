import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

/**
 * Satu helper konfirmasi untuk seluruh aplikasi.
 *
 * Pemakaian di Blade:
 *   window.kopsyaConfirm({ title: '...', text: '...' }).then((ok) => ok && $wire.delete(1))
 *
 * Helper ini sengaja mengembalikan Promise<boolean> agar bisa dipakai di
 * ekspresi Alpine mana pun tanpa perlu memasang instance Swal di setiap komponen.
 */
const toneColors = {
    danger: '#a12a2a',
    warning: '#8a6a2f',
    primary: '#0f5c49',
    success: '#157f5f',
};

window.Swal = Swal;

window.kopsyaConfirm = async function kopsyaConfirm(options = {}) {
    const {
        title = 'Konfirmasi tindakan',
        text = '',
        confirmText = 'Ya, lanjutkan',
        cancelText = 'Batal',
        tone = 'danger',
        icon = 'warning',
    } = options;

    // Fallback bila aset JS belum dibangun (mis. halaman error tanpa Vite).
    if (typeof Swal === 'undefined' || typeof Swal.fire !== 'function') {
        return window.confirm(`${title}\n\n${text}`.trim());
    }

    const result = await Swal.fire({
        title,
        text,
        icon,
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        reverseButtons: true,
        focusCancel: icon === 'warning' || icon === 'error',
        confirmButtonColor: toneColors[tone] ?? toneColors.primary,
        cancelButtonColor: '#e7e1d6',
        background: '#faf8f3',
        color: '#0b1f1a',
        customClass: {
            popup: 'kopsya-swal',
            title: 'kopsya-swal__title',
            htmlContainer: 'kopsya-swal__text',
            confirmButton: 'kopsya-swal__confirm',
            cancelButton: 'kopsya-swal__cancel',
        },
        buttonsStyling: false,
    });

    return result.isConfirmed;
};

/**
 * Dialog input teks (mis. alasan penolakan) dengan validasi bawaan.
 * Mengembalikan Promise<string|null>.
 */
window.kopsyaPrompt = async function kopsyaPrompt(options = {}) {
    const {
        title = 'Masukkan keterangan',
        text = '',
        inputLabel = '',
        inputPlaceholder = '',
        confirmText = 'Simpan',
        cancelText = 'Batal',
        icon = 'question',
    } = options;

    if (typeof Swal === 'undefined' || typeof Swal.fire !== 'function') {
        return window.prompt(title, '');
    }

    const result = await Swal.fire({
        title,
        text,
        icon,
        input: 'textarea',
        inputLabel,
        inputPlaceholder,
        inputAttributes: { maxlength: 500 },
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: cancelText,
        reverseButtons: true,
        confirmButtonColor: toneColors.danger,
        cancelButtonColor: '#e7e1d6',
        background: '#faf8f3',
        color: '#0b1f1a',
        inputValidator: (value) => (value === null || value.trim() === '' ? 'Alasan penolakan wajib diisi.' : undefined),
        customClass: {
            popup: 'kopsya-swal',
            title: 'kopsya-swal__title',
            htmlContainer: 'kopsya-swal__text',
            confirmButton: 'kopsya-swal__confirm',
            cancelButton: 'kopsya-swal__cancel',
            input: 'kopsya-swal__input',
        },
        buttonsStyling: false,
    });

    return result.isConfirmed ? String(result.value ?? '').trim() : null;
};

/**
 * Notifikasi ringan setelah aksi selesai (mis. salin kode kesalahan).
 */
window.kopsyaToast = function kopsyaToast(message, icon = 'success') {
    if (typeof Swal === 'undefined' || typeof Swal.fire !== 'function') {
        return;
    }

    void Swal.fire({
        toast: true,
        position: 'bottom-end',
        timer: 2200,
        timerProgressBar: true,
        showConfirmButton: false,
        icon,
        title: message,
        background: '#faf8f3',
        color: '#0b1f1a',
        customClass: { popup: 'kopsya-swal__toast' },
    });
};
