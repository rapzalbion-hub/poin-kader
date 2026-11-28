# POIN KADER — Panduan Desain

## Identitas
Satu aplikasi untuk IPNU dan IPPNU. Logo resmi berdampingan di landing dan login:
public/images/logo/ranting-nglarangan.png. Jangan membuat atau mengubah logo.
Lokasi: Ranting Nglarangan, Kec. Kanor.
Tagline: Mencatat Aktivitas, Mengapresiasi Kontribusi, Membangun Kader yang Aktif.

## Warna
Primary #047857 | Primary Dark #065F46 | Accent #10B981 | Light Green #D1FAE5
Background #F8FAF7 | Surface #FFFFFF | Heading #1E293B | Body #475569
Secondary text #64748B | Border #E2E8F0
Success #16A34A | Warning #F59E0B | Danger #DC2626 | Info #2563EB

## Tipografi dan bentuk
Font Inter (sudah dipasang via @fontsource/inter). Radius 10–14px.
Bayangan lembut, minim gradient. Ikon: Bootstrap Icons.

## Layout
Desktop: sidebar hijau gelap di kiri, topbar, konten off-white, kartu putih.
Mobile: sidebar menjadi drawer; kartu tersusun vertikal; tabel responsif.
Anggota di mobile: bottom navigation (Beranda, Kegiatan, Poin, Profil).

## Komponen wajib
Judul halaman, breadcrumb, empty state, loading state, error state,
notifikasi sukses, modal konfirmasi untuk aksi penting, pagination,
pencarian dan filter pada tabel.

## Status warna badge
Presensi: pending=warning, approved=success, rejected=danger.
Kegiatan: draft=secondary, published=primary, ongoing=warning,
completed=success, cancelled=danger.