/**
 * Kirim event GA4 dari sisi klien.
 *
 * `window.gtag` hanya ada kalau root template menyuntikkan tag — yaitu tenant
 * yang punya Measurement ID dan paketnya memuat `google_analytics` — jadi
 * pemanggil tidak perlu memeriksa apa pun: tanpa tag, panggilan ini no-op.
 * Nama event dipilih spesifik (`generate_lead`, `whatsapp_click`, …) supaya
 * langsung tampil sebagai baris event di laporan GA4 tanpa perlu mendaftarkan
 * custom dimension.
 */
export function trackEvent(
    name: string,
    params: Record<string, string | number | boolean> = {},
): void {
    window.gtag?.('event', name, params);
}
