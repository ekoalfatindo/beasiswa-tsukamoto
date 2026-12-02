/**
 * Seluruh teks footer dipusatkan di sini agar tidak ditulis berulang pada
 * komponen halaman. Ubah konten footer cukup pada file ini.
 */
const APP_NAME = 'Management Scholarship'
const DEVELOPER = 'Eko Subianto'
const DESCRIPTION =
  'Penilaian dan seleksi beasiswa berbasis metode Tsukamoto yang terukur dan transparan.'

export const FOOTER = {
  auth: {
    title: APP_NAME,
    description: DESCRIPTION,
    attribution: `Developed with ❤️ by ${DEVELOPER}`,
    usage: 'Free to Use · Voluntary Donation',
    copyright: `© 2026 ${APP_NAME}. All Rights Reserved.`,
  },
  dashboard: {
    // Dirender sebagai satu baris horizontal pada layar desktop.
    items: [
      APP_NAME,
      DESCRIPTION,
      `Developed with ❤️ by ${DEVELOPER}`,
      'Free to Use · Voluntary Donation',
      `© 2026 ${APP_NAME}. All Rights Reserved.`,
    ],
  },
}
