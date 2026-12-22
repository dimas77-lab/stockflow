<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { CircleHelp, X } from '@lucide/vue';
import { computed, ref } from 'vue';

type HelpContent = {
    title: string;
    purpose: string;
    usage: string;
};

const page = usePage();
const open = ref(false);

const helpByPage: Record<string, HelpContent> = {
    'auth/Login': {
        title: 'Masuk',
        purpose: 'Mengautentikasi akun dan membuka fitur sesuai role.',
        usage: 'Masukkan email akun dan password. Jika akses ditolak, minta administrator meninjau role dan permission route.',
    },
    'auth/Register': {
        title: 'Registrasi',
        purpose: 'Membuat akun baru bila registrasi publik diaktifkan.',
        usage: 'Isi data akun dan password. Registrasi publik StockFlow dimatikan secara default.',
    },
    'auth/ForgotPassword': {
        title: 'Lupa password',
        purpose: 'Memulai proses reset password melalui email.',
        usage: 'Masukkan email akun dan ikuti instruksi reset yang dikirim oleh sistem.',
    },
    'auth/ResetPassword': {
        title: 'Reset password',
        purpose: 'Mengganti password yang terlupa atau perlu dirotasi.',
        usage: 'Gunakan password baru yang unik dan konfirmasi sebelum menyimpan.',
    },
    'auth/VerifyEmail': {
        title: 'Verifikasi email',
        purpose: 'Memastikan alamat email akun dapat digunakan.',
        usage: 'Buka tautan verifikasi yang dikirim ke email, lalu kembali ke aplikasi.',
    },
    'auth/TwoFactorChallenge': {
        title: 'Verifikasi dua faktor',
        purpose: 'Melindungi akun dengan faktor autentikasi tambahan.',
        usage: 'Masukkan kode autentikator atau kode pemulihan yang valid.',
    },
    'auth/ConfirmPassword': {
        title: 'Konfirmasi password',
        purpose: 'Mengonfirmasi identitas sebelum perubahan sensitif.',
        usage: 'Masukkan password akun saat ini untuk melanjutkan.',
    },
    Dashboard: {
        title: 'Dashboard',
        purpose: 'Ringkasan penjualan, pesanan, stok rendah, dan ekspor.',
        usage: 'Pantau kartu ringkasan dan daftar stok. Atur rentang tanggal untuk meminta ekspor laporan; unduh hasil setelah status selesai.',
    },
    'Dashboard/Index': {
        title: 'Dashboard',
        purpose: 'Ringkasan penjualan, pesanan, stok rendah, dan ekspor.',
        usage: 'Pantau kartu ringkasan dan daftar stok. Atur rentang tanggal untuk meminta ekspor laporan; unduh hasil setelah status selesai.',
    },
    'Products/Index': {
        title: 'Produk',
        purpose: 'Mengelola katalog, harga, stok fisik, dan batas minimum.',
        usage: 'Cari berdasarkan nama/SKU, gunakan filter, lalu pilih produk untuk melihat atau mengubah datanya. Catat stok masuk melalui aksi Stock In.',
    },
    'Products/Form': {
        title: 'Form produk',
        purpose: 'Membuat produk baru atau memperbarui detail katalog.',
        usage: 'Isi SKU, nama, kategori, harga, dan batas minimum. Stok awal dicatat sebagai pergerakan stok agar riwayat inventaris tetap lengkap.',
    },
    'StockMovements/Index': {
        title: 'Pergerakan stok',
        purpose: 'Melihat audit perubahan stok dan reservasi.',
        usage: 'Gunakan pencarian dan filter produk/jenis untuk menelusuri pergerakan. Pergerakan dibuat oleh transaksi produk dan pesanan.',
    },
    'Orders/Index': {
        title: 'Pesanan',
        purpose: 'Mengelola draft, reservasi stok, pemenuhan, dan pembatalan.',
        usage: 'Buat draft, periksa detail, lalu konfirmasi untuk mereservasi stok. Aksi yang tersedia mengikuti status pesanan dan permission akun.',
    },
    'Orders/Form': {
        title: 'Form pesanan',
        purpose: 'Menyusun draft pesanan dengan harga yang divalidasi server.',
        usage: 'Pilih pelanggan dan tambahkan baris produk. Total di layar adalah perkiraan; server menghitung ulang saat menyimpan.',
    },
    'Orders/Show': {
        title: 'Detail pesanan',
        purpose: 'Melihat snapshot item, total, dan riwayat status pesanan.',
        usage: 'Tinjau item dan timeline, lalu gunakan aksi yang tersedia. Sales hanya mengelola pesanan miliknya; warehouse menangani pemenuhan.',
    },
    'Admin/Users/Index': {
        title: 'Pengguna',
        purpose: 'Mengelola akun aktif, role, dan akses dasar pengguna.',
        usage: 'Cari akun, buat pengguna dengan role, atau nonaktifkan aksesnya. Perubahan role menyinkronkan permission pengguna.',
    },
    'Admin/Users/Form': {
        title: 'Form pengguna',
        purpose: 'Membuat akun atau memperbarui data dan role.',
        usage: 'Pilih role sesuai tanggung jawab. Saat mengedit, biarkan password kosong untuk mempertahankan password saat ini.',
    },
    'Admin/Roles/Index': {
        title: 'Role',
        purpose: 'Mengelompokkan permission untuk beberapa pengguna.',
        usage: 'Buat role sesuai tugas, lalu atur route yang diizinkan pada Permission Access. Hindari mengaktifkan Super Admin kecuali benar-benar diperlukan.',
    },
    'Admin/Roles/Form': {
        title: 'Form role',
        purpose: 'Membuat atau mengubah kelompok akses.',
        usage: 'Isi nama dan deskripsi. Slug dibuat otomatis dari nama; Super Admin melewati pemeriksaan permission, jadi gunakan dengan hati-hati.',
    },
    'Admin/PermissionAccess/Index': {
        title: 'Permission Access',
        purpose:
            'Mengatur izin berbasis route untuk role dan pengecualian per pengguna.',
        usage: 'Pilih Role atau User khusus, cari route, lalu centang akses. Memilih node parent menerapkan izin ke semua child; perubahan role menyinkronkan ulang akses efektif user.',
    },
    'Admin/PermissionAccess/Form': {
        title: 'Form permission',
        purpose: 'Menambahkan node izin ke hierarki route.',
        usage: 'Isi nama dan pilih parent. Segmen route dibuat otomatis; tinjau route lengkap sebelum menyimpan.',
    },
    'Admin/PermissionFail/Index': {
        title: 'Log akses ditolak',
        purpose:
            'Mengaudit permintaan route yang ditolak atau belum terdaftar.',
        usage: 'Gunakan route, status, dan jumlah hit untuk menyelidiki. Hapus catatan hanya setelah audit selesai.',
    },
    'settings/Profile': {
        title: 'Profil',
        purpose: 'Memperbarui nama dan email akun pribadi.',
        usage: 'Simpan perubahan profil dan ikuti verifikasi email bila diminta.',
    },
    'settings/Appearance': {
        title: 'Tampilan',
        purpose: 'Mengatur preferensi tema dan tampilan aplikasi.',
        usage: 'Pilih tema yang diinginkan; preferensi diterapkan pada sesi berikutnya.',
    },
    'settings/Security': {
        title: 'Keamanan',
        purpose: 'Mengelola password, autentikasi dua faktor, dan passkeys.',
        usage: 'Gunakan password unik dan aktifkan faktor tambahan untuk melindungi akun.',
    },
};

const help = computed(
    () =>
        helpByPage[page.component] ?? {
            title: 'Panduan halaman',
            purpose: 'Ringkasan tujuan halaman ini.',
            usage: 'Gunakan kontrol yang tersedia. Akses dan aksi dibatasi oleh permission akun.',
        },
);
</script>

<template>
    <div class="fixed right-5 bottom-5 z-50">
        <section
            v-if="open"
            class="mb-3 w-[min(22rem,calc(100vw-2rem))] rounded-xl border bg-popover p-4 text-popover-foreground shadow-xl"
            role="dialog"
            aria-labelledby="feature-help-title"
        >
            <div class="mb-2 flex items-center justify-between gap-3">
                <h2 id="feature-help-title" class="font-semibold">
                    {{ help.title }}
                </h2>
                <button
                    type="button"
                    class="rounded-md p-1 text-muted-foreground hover:bg-muted"
                    aria-label="Tutup panduan"
                    @click="open = false"
                >
                    <X class="size-4" />
                </button>
            </div>
            <p class="text-sm"><strong>Tujuan:</strong> {{ help.purpose }}</p>
            <p class="mt-2 text-sm text-muted-foreground">
                <strong>Cara pakai:</strong> {{ help.usage }}
            </p>
        </section>
        <button
            type="button"
            class="ml-auto flex size-11 items-center justify-center rounded-full bg-primary text-primary-foreground shadow-lg transition hover:scale-105 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :aria-label="
                open ? 'Tutup panduan halaman' : 'Buka panduan halaman'
            "
            :aria-expanded="open"
            @click="open = !open"
        >
            <CircleHelp class="size-5" />
        </button>
    </div>
</template>
