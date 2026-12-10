# Arsitektur Pemisahan (Decoupling) Green Forum Standalone

## 1. Audit & Pemetaan Dependensi (Portal -> Standalone)
| Komponen | Kondisi Monolith (`program.instituthijauindonesia.or.id`) | Kondisi Standalone (`forum.instituthijauindonesia.or.id`) |
|---|---|---|
| **Database** | Tabel `discussions`, `discussion_comments`, `discussion_reactions`, `discussion_favorites`, `discussion_reports`, `user_notifications` berbagi DB dengan tabel Program/Event/User | Database terisolasi (`forum_instituthijau`) dengan tabel `users` ringan (`portal_user_id`, `is_verified`, `is_forum_restricted`, `is_blocked`, `role`) + `forum_notifications` |
| **Autentikasi** | Session Laravel monolith & middleware `auth` langsung ke DB Portal | One-Time SSO Token handshake (`/sso/forum` -> `/sso/callback` -> `/api/sso/validate`) + JWT Bearer (`ForumJwtService`) untuk API |
| **Media & Avatar** | Mengakses `storage/` lokal Portal secara langsung | URL avatar disinkronkan via `avatar_url` dari Portal/CDN; media lampiran forum disimpan di disk terisolasi `forum_storage` |
| **API Internal** | Tidak ada API terpisah | REST API `/api/v1/forum/*` + webhook `/api/v1/forum/moderation/sync-user` |

## 2. Isolasi & Migrasi Data Historis
1. Siapkan database baru `forum_instituthijau` dan konfigurasi `PORTAL_DB_*` di `.env`.
2. Jalankan migrasi skema terisolasi:
   ```bash
   php artisan migrate --force
   ```
3. Simulasi & eksekusi migrasi data historis dari Portal beserta verifikasi integritas:
   ```bash
   php artisan forum:migrate-from-portal --dry-run
   php artisan forum:migrate-from-portal
   ```

## 3. Strategi Cutover & Rollback
### Cutover (Zero-Downtime)
1. Deploy `forum.instituthijauindonesia.or.id` (Docker / CloudPanel PHP 8.4) dan arahkan DNS subdomain `forum.instituthijauindonesia.or.id`.
2. Jalankan migrasi inkremental akhir (`php artisan forum:migrate-from-portal`).
3. Aktifkan tautan tombol **Green Forum** di Portal agar mengarah ke `route('sso.forum')` (`/sso/forum`).
4. Pasang redirect 301/SSO di Portal untuk `/forum` -> `/sso/forum`.

### Rollback
Jika terjadi kendala kritis pasca-cutover:
1. Kembalikan route `/forum` di Portal ke `ForumController@index` (data historis di DB Portal tetap utuh / read-only backup).
2. Arahkan tombol navbar Portal kembali ke `/forum` internal.
3. Jalankan `php artisan route:cache` di Portal dalam hitungan detik tanpa kehilangan data.
