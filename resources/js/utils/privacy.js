/**
 * Helper penyamaran data pribadi pelanggan (NIK & No. WhatsApp) di UI.
 */

export function maskNik(nik) {
    if (!nik) return '-';
    const clean = String(nik).trim();
    if (!clean) return '-';
    const len = clean.length;
    if (len <= 4) return '*'.repeat(len);
    if (len <= 8) return clean.slice(0, 2) + '*'.repeat(len - 4) + clean.slice(-2);
    return clean.slice(0, 4) + '*'.repeat(len - 8) + clean.slice(-4);
}

export function maskPhone(phone) {
    if (!phone) return '-';
    const clean = String(phone).trim();
    if (!clean) return '-';
    const len = clean.length;
    if (len <= 4) return '*'.repeat(len);
    if (len <= 8) return clean.slice(0, 2) + '*'.repeat(len - 4) + clean.slice(-2);
    return clean.slice(0, 4) + '*'.repeat(len - 8) + clean.slice(-4);
}
