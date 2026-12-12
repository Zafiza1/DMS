# UI/UX Design Notes: Distribution Management System (DMS)

| Field | Value |
|---|---|
| Stage | 4 — UI/UX Design |
| Version | 0.2 |
| Author | ui-ux-designer |
| Inputs | PRD-0001 v0.5, CR-0001 v0.3 (approved 2026-12-10, APR-0008), SYSTEM-FLOW (being updated in parallel by system-architect), UX-REVIEW-0001 |
| Status | Draft v0.2 — pending approval (change entry for CR-0001, Gate S4). v0.1 stays approved (APR-0002) until v0.2 is approved |
| Note | Figma/MagicPath not configured (zero-cost mode); wireframes are structured markdown, as in v0.1. UI language is Bahasa Indonesia (confirmed by CR-09/CR-11: all messages are Indonesian). |

## 0. What changed from v0.1
| Area | v0.1 | v0.2 |
|---|---|---|
| Roles | Requester, Approver, Planner, Fleet coordinator, Warehouse, Admin, Manager, Auditor, Driver | Four web roles: **Super Admin, Manager, Supervisor, Admin** (display "Admin", code `dist_admin`) + field roles **Supir** and **Kernet** (PWA only) (CR-0001 §3b) |
| Navigation | Flat route list | Role-based navigation (§2) |
| SCR-01 | Requester form with dept-head approval and emergency flag | Admin enters on behalf of a department; channel + evidence; location master picker; urgent reason (§3.1) |
| SCR-02 | Queue with approval status | Request list with URL filters (FR-009) + queue as a preset (§3.2) |
| SCR-03 | Drag a whole request | Order-pool filters, per-cylinder cards, "pindahkan N", keyboard path, weight only (§3.3) |
| New | — | SCR-09 plan list filters, SCR-10/11 locations, SCR-12 vehicle detail, SCR-13 crew, SCR-14 schedule board, SCR-15/19 ERP sync, SCR-16 readiness, SCR-17/18 users and roles, SCR-20..26 driver/helper PWA, §6 error and warning patterns, §7 glossary |
| SCR-06 | Driver trip detail (mobile web) | Superseded by SCR-20..26 (PWA) |
| Retired | Emergency flag, department-head approval, volume checks | Removed from every screen (CR-12, CR-02, CR-13) |

Screen IDs SCR-04, 05, 07, 08 are carried over unchanged in Appendix A (not part of Sprint 3; reconciliation and warehouse are later phases).

## 1. Design Principles
1. **Four web roles, one field app** — each role sees only the menu it can use; the PWA is a separate, glanceable surface for Supir and Kernet.
2. **Status is always visible** — every request, plan, trip and vehicle shows its state, and who must act next.
3. **Hard constraints surface early** — expired documents, clashes, capacity and cargo conflicts appear at planning time, not at dispatch.
4. **Never silent** — every soft condition is a visible warning, every failure an Indonesian message with a next step (NFR-008..010). No data is dropped without telling the user.
5. **Filters are addresses** — list filters live in the URL so a view can be bookmarked and shared.
6. **Mobile-first for the field app** — one hand, 360 px, targets of at least 44 px, offline-tolerant, camera-first evidence.
7. **One vocabulary** — the glossary (§7) is the only source of UI terms; no English left in the interface.
8. **Consistent with the company visual language** — React + Tailwind as in Asset_Tracker; the implemented components (`Card`, `Badge`, `Alert`, `EmptyState`, `Loading`, `Pagination`, `Steps`) stay the base.

## 2. Information Architecture and Role-Based Navigation

### 2.1 Roles as shown to users
| Display name | Code | Surface |
|---|---|---|
| Super Admin | `super_admin` | Web |
| Manager | `manager` | Web |
| Supervisor | `supervisor` | Web |
| Admin | `dist_admin` | Web (shown as "Admin"; in long text "Admin Distribusi") |
| Supir | `driver` | PWA only |
| Kernet | `helper` | PWA only |

A user with several roles sees the union of menus. The profile line in the sidebar lists roles joined by " · " (for example "Supervisor · Admin"). Menu entries a user may not open are hidden, not disabled. Opening such a URL directly shows the 403 state (§6.3).

### 2.2 Sitemap and visibility
```
DMS Web App
├── PERMINTAAN
│   ├── /requests/new            Request baru                     [Admin]
│   ├── /requests                Daftar request (filters in URL)  [all four]
│   └── /requests/:id            Detail request                   [all four]
├── DISTRIBUSI
│   ├── /queue                   Antrian distribusi (preset of the list; validate / plan)  [Manager, Supervisor; Admin and Super Admin read-only]
│   ├── /plans                   Rencana distribusi (list + filters)                        [all four]
│   ├── /plans/new, /plans/:id/edit   Penyusun rencana                                      [Manager, Supervisor]
│   ├── /plans/:id               Detail rencana (approve for Manager)                       [all four]
│   └── /schedule                Jadwal armada (board)                                      [all four]
├── ARMADA & DATA
│   ├── /fleet/vehicles, /fleet/vehicles/:id   Kendaraan   [Super Admin, Supervisor edit; Manager, Admin view]
│   ├── /fleet/crew, /fleet/crew/:id           Supir & kru [Super Admin, Supervisor edit; Manager, Admin view]
│   └── /locations, /locations/:id             Lokasi      [Super Admin, Supervisor edit; no menu for Manager or Admin]
├── INTEGRASI
│   └── /erp-sync                Sinkronisasi ERP: log [all four]; "Sync sekarang" [Admin, Manager]
├── LAPORAN
│   ├── /reports                 KPI                    [Manager, Super Admin]
│   ├── /reports/manual-intake   Kontrol input manual   [Manager, Super Admin]
│   └── /audit                   Log audit              [Manager, Super Admin]
└── ADMINISTRASI [Super Admin]
    ├── /admin/users             Pengguna & peran
    ├── /admin/role-requests     Konfirmasi perubahan peran
    └── /admin/settings          Pengaturan sistem, koneksi ERP
```
Warehouse (`/warehouse`) and reconciliation (`/reconciliation`) entries from v0.1 return when those modules are built (Admin and Manager for reconciliation, per CR-0001 §3b).

### 2.3 Menu per role (what the sidebar shows)
| Menu entry | Super Admin | Manager | Supervisor | Admin |
|---|---|---|---|---|
| Request baru | — | — | — | yes |
| Daftar request | view | view | view | yes |
| Antrian distribusi | view | validate, plan | validate, plan | view |
| Rencana distribusi | view | approve, build | build, submit | view |
| Jadwal armada | yes | yes | yes | yes |
| Kendaraan | edit | view | edit | view |
| Supir & kru | edit | view | edit | view |
| Lokasi | edit | — (no menu entry, CR §3b) | edit | — (picker only) |
| Sinkronisasi ERP | log + settings | log + Sync sekarang | log | log + Sync sekarang |
| KPI, Kontrol input manual, Log audit | yes | yes | — | — |
| Pengguna & peran, Pengaturan | yes | — | — | — |

"view" means the screen opens read-only: action buttons are not rendered and a one-line note names who edits ("Hanya Supervisor atau Super Admin yang dapat mengubah data kendaraan.").

### 2.4 Landing page per role
| Role | Opens on | Why |
|---|---|---|
| Super Admin | `/admin/users` | Users, roles, settings are its work; no operational screens to act on |
| Manager | `/plans?status=pending_approval` | Plans waiting for approval |
| Supervisor | `/queue` | Requests to validate and plan |
| Admin | `/requests?needsAction=1` | Drafts, ERP requests "Perlu dilengkapi" and requests "Dikembalikan" |
| Multiple roles | Landing of the highest in this order: Manager, Supervisor, Admin, Super Admin | |

### 2.5 Sidebar wireframe (Supervisor)
```
+------------------------------+
| [truck] DMS                  |
|  Distribution Management     |
|------------------------------|
| DISTRIBUSI                   |
|  > Antrian distribusi   (7)  |
|    Rencana distribusi        |
|    Jadwal armada             |
| PERMINTAAN                   |
|    Daftar request            |
| ARMADA & DATA                |
|    Kendaraan                 |
|    Supir & kru               |
|    Lokasi                    |
| INTEGRASI                    |
|    Sinkronisasi ERP   [!]    |
|------------------------------|
| (SB) Siti B.                 |
|  Supervisor      [Keluar]    |
+------------------------------+
```
- Group order follows the role's primary work (the group holding the landing page comes first).
- Counts (for example "7" requests waiting) are text, not only color. `[!]` is an icon plus the accessible name "Sinkronisasi ERP, ada peringatan".
- Mobile (below 1024 px): header with menu button and the current page title; the menu opens as a modal drawer (focus moves in, Escape closes, focus returns), as implemented today.

## 3. Key Screens — Wireframes

### 3.1 SCR-01: Request baru (`/requests/new`, `/requests/:id/edit`) — Admin

Who: Admin only (CR-02, FR-001). The page title shows the status chip ("Draft", "Dikembalikan", "Perlu dilengkapi" for an ERP draft).

```
+--------------------------------------------------------------------+
| < Daftar request                                                    |
| Request baru                    [Draft]   [Simpan draft] [Kirim ke review] |
| Dientry atas nama departemen peminta. Request langsung ke Distribusi. |
+--------------------------------------------------------------------+
| (1) SIAPA YANG MEMINTA                                             |
|  Departemen peminta *  [Sales        v]                            |
|  Nama peminta *        [Budi               ]                       |
|  Kontak peminta        [0812... / budi@...  ]  (tidak harus pengguna DMS) |
|  Saluran permintaan *  ( ) Memo ( ) Email ( ) WhatsApp ( ) Telepon ( ) Lainnya |
|  Referensi saluran     [No. memo / subjek email / nomor WA ......] |
|  Bukti lampiran {*}    [ memo-123.pdf  x ] [+ Tambah berkas/foto]  |
|    Wajib untuk memo dan email; opsional untuk saluran lain.        |
|    (error) Lampirkan memo sebagai bukti                           |
+--------------------------------------------------------------------+
| (2) APA YANG DIBUTUHKAN                                            |
|  Jenis request *   [Pengiriman (DLV) v]  Dibutuhkan paling lambat [date][time] |
|  Prioritas *  ( ) Rendah  (o) Normal  ( ) Tinggi  ( ) Urgent       |
|    -- when Urgent is selected, at once: --                         |
|  Kenapa urgent? *  [........................................]     |
|    Min. 10 dan maks. 500 karakter                         0/500    |
|    (error) Alasan urgent wajib diisi (min. 10 karakter)            |
|  Referensi dokumen  [SO v] [SO-2026-0012]   Deskripsi [...]        |
+--------------------------------------------------------------------+
| (3) MUATAN                                                         |
|  # Arah        Deskripsi          Jml  Satuan   Berat (kg)  Kelas muatan |
|  1 [Kirim v]  [Oksigen 6 m3 ]   [10] [tabung]   [ 600 ]    [Gas bertekanan v] [hapus] |
|  (warning) Berat belum diisi — perencana tidak dapat menghitung kapasitas |
|  [+ Tambah baris muatan]        Tidak ada kolom volume.            |
+--------------------------------------------------------------------+
| (4) RUTE                                                           |
|  1 [Ambil v]  Lokasi * [Cari lokasi: nama, kode, kota .....  v]    |
|       Gudang Utama Gresik (WH-001) — Gresik       Jendela waktu 08:00-16:00 |
|  2 [Antar v]  Lokasi * [Cari lokasi ...]                           |
|       list: PT Maju Jaya (C-014) - Surabaya                        |
|             --------------------------------                       |
|             [+ Tambah lokasi baru]                                 |
|       (empty search) Tidak ada lokasi "xyz". [+ Tambah lokasi baru]|
|  [+ Tambah titik singgah]                                          |
+--------------------------------------------------------------------+
| Kolom bertanda * wajib diisi.                 [Batal] [Simpan draft] [Kirim ke review] |
+--------------------------------------------------------------------+
```

Behaviour
- **Admin entry on behalf of a department**: the department, requester name and contact are about the requester, not the signed-in user. After saving, the detail page states "Dientry oleh Rina atas permintaan Budi (Sales) via telepon".
- **Draft**: "Simpan draft" saves with minimum fields (jenis, departemen, nama peminta). A saved request is `draft`. Autosave every 30 s while the form is dirty, shown as "Draft tersimpan 14:32". "Kirim ke review" validates fully and moves the request to `in_review` (status text: "Menunggu validasi Supervisor atau Manager"). No department-head step.
- **Channel and evidence**: evidence is required for Memo and Email (inline error "Lampirkan memo sebagai bukti" / "Lampirkan email sebagai bukti" under the attachment control; submit refused). Attachment limits: types and size are an API decision, shown as hint text once defined (UQ-5).
- **Urgent** (CR-12): selecting "Urgent" inserts the field "Kenapa urgent?" directly under the priority group, in the same render. It is announced to screen readers (live region: "Kolom Kenapa urgent? muncul dan wajib diisi"); focus is not stolen. Counter shows the trimmed length. Rules: 10 to 500 characters after trimming. Messages: empty or under 10: "Alasan urgent wajib diisi (min. 10 karakter)"; over 500: "Alasan urgent maksimal 500 karakter". Changing away from Urgent hides the field but keeps the text in the form until submit (history keeps it on the server). There is no emergency checkbox and no approval path.
- **Cargo**: weight in kg only. Weight missing gives a warning on entry (not an error) next to the line; the API gives `WEIGHT_MISSING` at plan validation. Lines with any data but no description are an error, never silently dropped (UX-REVIEW UXR-016).
- **Location picker** (FR-008a): a combobox (ARIA combobox pattern) searching the active locations by code, name, city. Each option shows name, code, type and city. Inactive locations are not offered. The last option is always "+ Tambah lokasi baru".
- **Tambah lokasi** (SCR-01a, dialog; Admin may add, Supervisor and Super Admin too):
```
+----------------------------------------------+
| Tambah lokasi baru                      [x]  |
| Nama *        [PT Maju Jaya            ]     |
| Jenis *       [Pelanggan v]                  |
| Alamat *      [Jl. ...................]      |
| Kota *        [Surabaya]   Wilayah * [Jatim v]|
| Kontak        [Pak Hendra] Telepon [0812...] |
| Jendela waktu [08:00]-[16:00]  Catatan akses [...] |
| Koordinat (opsional)  [lat] [long]           |
| (warning) Lokasi mirip sudah ada: "PT Maju Jaya, Jl. ..." [Pakai yang ini] |
| [Batal]                    [Simpan ke master lokasi] |
+----------------------------------------------+
```
  The code is generated by the system (shown after saving). A similar-name hint reduces duplicates (final rule = S8 criteria). The dialog traps focus, Escape cancels, focus returns to the picker, and the new location is selected in the stop.
- **ERP draft** ("Perlu dilengkapi"): the same form opens with a warning panel on top listing missing fields as links ("Lokasi pemasok belum ada di master lokasi" > focuses the stop). Fields from ERP are read-only badges "dari ERP"; the Admin completes the rest, then "Kirim ke review". The person who completes or submits an ERP draft cannot later validate it (message in §6.4).
- **Dikembalikan**: a reviewer note appears at the top ("Catatan dari Supervisor: ..."); the form is editable; button "Kirim ulang ke review".
- Permission edge: users other than Admin who open the URL see 403 ("Anda tidak punya akses").

States
| State | Design |
|---|---|
| Loading (edit) | Skeleton of the four cards; `role="status"` "Memuat request..." |
| Dirty + leaving | Dialog "Perubahan belum disimpan" [Tetap di halaman] [Simpan draft] [Buang perubahan] |
| 422 | Summary at the top (links to each field, focus moves to the summary) plus inline message under each field plus icon on the field (not color alone) |
| 409 | Banner "Data sudah diubah orang lain, muat ulang" with [Muat ulang]; the user's text is kept in the clipboard-style "Salinan isian Anda" panel until reload (UQ-8) |
| Success | Navigate to detail with toast "Request DR-0123 dikirim ke review" |
| Submit in flight | Button "Mengirim..." and the form is read-only |

### 3.2 SCR-02: Antrian distribusi and SCR-02a: Daftar request (`/queue`, `/requests`)

One list component with two entry points. `/requests` is the full list (all roles); `/queue` is the same component preset to `status=in_review,validated` plus the action column (Validasi, Rencanakan, selection for plans).

```
+--------------------------------------------------------------------------+
| Daftar request                                       [+ Request baru] (Admin) |
| [ERP banner: see SCR-15 — shown only when a sync failed or is running]   |
+--------------------------------------------------------------------------+
| Cari [kode, ref bisnis, nama peminta ........ ]   [Filter lainnya v]  [Hapus semua filter] |
| Status [Semua v] Asal [Semua v] Jenis [..v] Departemen [..v] Prioritas [Rendah][Normal][Tinggi][Urgent] |
| Dibutuhkan [dari][sampai]  Dibuat [dari][sampai]  Lokasi [..v]  Kelas muatan [..v]  Dientry oleh [..v] |
| Filter aktif: [Status: Menunggu validasi x] [Asal: ERP x] [Urgent x]      |
+--------------------------------------------------------------------------+
| Menampilkan 25 dari 132 request                          Urut: [Prioritas v] |
| Kode      Asal   Jenis Dept   Prioritas  Dibutuhkan   Status             Dientry oleh |
| DR-0102   ERP    DLV   Sales  Tinggi     03-12 14:00  Menunggu validasi  Sistem |
| DR-0103   Manual PUP   Purch. Normal     03-12 16:00  Siap direncanakan  Rina   |
| DR-0104   Manual RET   CS     Urgent !   03-12 10:00  Draft              Rina   |
|   alasan urgent: "Pasokan oksigen RS habis malam ini"                      |
| DR-0105   ERP    DLV   Sales  Normal     05-12 09:00  Draft  [Perlu dilengkapi] |
|                                                    [< Sebelumnya] [Berikutnya >] |
+--------------------------------------------------------------------------+
```
- **Filters (FR-009)** and URL keys (proposal for the API/frontend contract, to be confirmed by system-architect; existing keys `status`, `type`, `dept`, `priority`, `dueBefore`, `inPlan`, `sort`, `cursor` are kept): `q`, `status`, `source` (`erp`/`manual`), `type`, `dept`, `priority` (comma list), `neededFrom`, `neededTo`, `createdFrom`, `createdTo`, `location`, `cargo`, `enteredBy`, `needsAction`. Empty value = key absent. Changing a filter resets the cursor; typed fields are debounced (400 ms) and replace history; selects push history.
- **Department**, **Dientry oleh**, **Lokasi** are selects/comboboxes with search (recognition, not typing a code as today).
- **Active filter chips** under the bar, each removable, plus "Hapus semua filter". The count "Menampilkan N dari M request" is always visible and announced politely after each change.
- **Origin badge** "ERP" (icon: plug) and "Manual" (icon: pencil), text always visible; ERP rows show the ERP document no under the code.
- **Urgent** rows show the badge and the reason on a second line (truncated to 1 line with "selengkapnya"); full text in the detail.
- **Empty with filters**: "Tidak ada request yang cocok dengan filter: Status Menunggu validasi, Asal ERP, Prioritas Urgent." [Hapus semua filter]. **Empty without filters**: "Belum ada request." plus [+ Request baru] for Admin.
- **Error**: Alert "Daftar request tidak dapat dimuat" [Coba lagi] (§6). **Loading**: skeleton rows with `role="status"`.
- **Row actions (queue preset)**: "Validasi" for rows `in_review` (Supervisor, Manager), "Rencanakan" for rows `validated` and not on a plan; rows can be selected (checkbox) to plan together; the sticky bar says "3 dipilih · [Rencanakan terpilih]". A row that cannot be selected shows the reason as visible text under the checkbox ("Sudah ada di rencana DP-0007"), not only a tooltip. Visible button text equals its accessible name ("Validasi DR-0102" starts with "Validasi").
- **Separation of duties shown up front (SoD)**: "Validasi" is **disabled** (not hidden) for the user who entered, completed or submitted that request, with the reason as visible text next to the button ("Anda mengentry request ini; Supervisor atau Manager lain yang memvalidasi" / "Anda melengkapi request ini; ..."). The server refusal messages in §6.4 stay as the backstop. The same rule applies on plan detail: "Setujui" (and "Kembalikan") is disabled for a Manager who created, edited or submitted the plan, with the visible text "Anda ikut menyusun atau mengajukan rencana ini; Manager lain yang menyetujui".
- **Selection survives filter changes** within the same list session and the bar shows "(2 di luar filter)". Clearing the selection is explicit (UXR-023).
- **Validate dialog**: shows requested priority and operational priority; choosing Urgent shows "Kenapa urgent?" at once (10..500). Refusals: "Anda tidak dapat memvalidasi request yang Anda entry sendiri" / "... yang Anda lengkapi sendiri".
- **Mobile (below 768 px)**: rows become cards (code, status, origin, priority, needed-by, actions); filters collapse into a "Filter (3)" sheet showing the same chips.
- **Admin's "needsAction" view**: drafts, "Dikembalikan" and "Perlu dilengkapi" first.

### 3.3 SCR-03: Penyusun rencana (`/plans/new`, `/plans/:id/edit`) — Manager, Supervisor

```
+----------------------------------------------------------------------------------+
| < Rencana distribusi    Penyusun rencana · DP-0007  [Draft] [Belum disimpan]       |
+----------------------------------------------------------------------------------+
| ORDER (POOL)                                   | PERJALANAN                      |
| Cari [kode, ref, lokasi ......]                |  [+ Tambah perjalanan]          |
| Jenis[..v] Dept[..v] Prioritas[..v]            |                                 |
| Dibutuhkan [dari][sampai] Wilayah[..v]         |  PERJALANAN 1  B 1234 CD        |
| Lokasi ambil/antar [..v] Kelas muatan [..v]    |  Supir [Andi v] Kernet [Joko +] |
| Asal [Semua v]            [Hapus filter (3)]   |  Tgl [..] Shift [Pagi v] Berangkat |
| Menampilkan 12 dari 87 order                   |  Muatan 3.200 / 4.000 kg (80%)  |
|------------------------------------------------|  DR-020 · 7 tabung oksigen      |
| DR-020  Urgent!  10 tabung oksigen             |  [!] KIR B 1234 CD habis 12-12-2026 |
|   [t1][t2][t3][t4][t5][t6][t7][t8][t9][t10]    |  Urutan muat / Titik singgah ...|
|   Pindahkan [ 3 ] tabung ke [Perjalanan 2 v] [Pindahkan] |                       |
| DR-021  Normal   5000 tabung LPG               |  PERJALANAN 2  B 5678 EF        |
|   5000 tabung, sisa 5000 (tanpa kartu)         |   DR-020 · 3 tabung oksigen     |
|                                                |                                 |
|   Pindahkan [  ] tabung ke [Perjalanan v] [Pindahkan] |                          |
| DR-022  Normal   20 karton (satu kuantitas)    +---------------------------------+
|   [Muat ke Perjalanan v]                       | CEK RENCANA   [Cek ulang]       |
+------------------------------------------------| 1 kesalahan - harus diperbaiki  |
                                                 | 2 peringatan - tinjau           |
                                                 | [Simpan draft] [Ajukan persetujuan] |
                                                 +---------------------------------+
```

**Order pool filters (FR-012a)**: text search (request code, business ref, location), type, department, priority, needed-by range, region, delivery/pickup location, cargo class, source (ERP/manual). All combine with AND; "Hapus filter (N)" clears in one click; the count "Menampilkan N dari M order" is always visible and announced politely. Filters are kept in the URL as on the list (`/plans/new?requests=...&q=...`). The pool replaces today's "Add request" picker (flat list capped at 100). Entering from the queue with a selection preloads those orders into the pool; the pool is also reachable without a selection (a Supervisor can start `/plans/new` and pick from the pool).

**Per-cylinder cards (FR-016a/b/c)**
- Applies to items with UoM "tabung" or cargo class `pressurized_gas` / `liquid_gas` (final rule UQ/OQ-5). Other items stay one quantity with the existing "Muat ke perjalanan" select and drag of the whole item.
- **Rendering rule**: cylinder cards are rendered **only for the expanded order** (one at a time in the pool), and **only when that order has 50 units or fewer**. Above 50 units no cards are rendered at all: the order shows the count and the "Pindahkan N" form only. Drag and drop uses native HTML5 DnD (no library).
- Each unit is a card (minimum 44 x 44 px, text "t3" or serial when known, FR-016b) inside a `role="group"` labelled "DR-020, oksigen, 10 tabung, sisa 10". Each card is a checkbox card (a native checkbox with a card-shaped label), so selection works by Space and by pointer with no custom widget role.
- **Drag**: pointer drag moves one card; if several are selected (click/Space toggles, Shift+click for ranges, checkbox in the group header "Pilih semua sisa"), dragging any selected card moves all. Drop target: the whole trip card. Drop shows "Lepas untuk memuat 3 tabung".
- **Above 50 units**: no cards; the order header reads "5000 tabung, sisa 5000" and the only path is the **"Pindahkan N" form** (the same form is also available for 50 units or fewer): number input (whole numbers only, label "Jumlah tabung", `inputmode="numeric"`), trip select, and the button "Pindahkan". "Pindahkan semua sisa" is a link-style button that fills N.
- **Keyboard-only path (all quantities)**: Tab to the item group > Tab to "Jumlah tabung" > type N > Tab to "Ke perjalanan" > Enter on "Pindahkan". On cards: Arrow keys move between cards, Space toggles selection, then the same form moves the selection ("Pindahkan terpilih (3)"). No action is available only by dragging (WCAG 2.5.7 in 2.2; also required by FR-016c).
- **Validation messages** (inline under the form, and announced): N empty or not a whole number above 0: "Jumlah harus bilangan bulat lebih dari 0"; N above remaining: "Sisa hanya 2 tabung"; cargo incompatible with the trip's other cargo or vehicle not eligible: "Muatan tidak boleh digabung: tabung oksigen dengan DR-031 (bahan berbahaya)" (the move is refused, nothing changes); would exceed capacity: "Hanya 4 dari 7 tabung yang muat di Perjalanan 1 (sisa kapasitas 120 kg)" with [Pindahkan 4]. For a drag of a single card the same rules apply; refusal shows the same sentence in the trip header and the status region.
- **Result feedback**: status region (polite): "7 tabung DR-020 dipindahkan ke Perjalanan 1. Sisa 3 tabung." Each trip lists "DR-020 · 7 tabung (±420 kg)". An "Urungkan" button for the last move stays available **until the next action** (no timer); the keyboard shortcut Ctrl+Z is scoped to the builder board (active only while focus is inside it, so it never hijacks text fields or the browser).
- **Totals**: the sum per item must equal the requested quantity; the pool group shows "Terpasang 10 / 10 tabung"; mismatch is a plan-check error `QTY_MISMATCH` ("Jumlah tabung tidak sama dengan permintaan").
- **Weight only**: load bars and the plan check use kg only (CR-13); volume and "m3" are removed from the pool, trip card and check panel. Weight unknown for a line shows an amber text warning "Berat belum diisi".
- **Trip resources**: vehicle select shows plate, type, capacity and a readiness text ("Siap", "STNK habis dalam 18 hari", "KIR habis 12-12-2026 — tidak dapat dipakai"); non-eligible vehicles stay visible but disabled with the reason. Drivers and kernet likewise ("SIM habis 18-12-2026", "Cuti 14-12 s/d 16-12"). **Shift** is a select from the shift list (UQ-2), not free text, so the schedule board can detect overlaps (FR-024a).
- **Plan check panel** (sticky right on wide screens, directly under the trips on small): errors in red with an icon and the word "Kesalahan", warnings amber with an icon and "Peringatan". The "Ajukan persetujuan" button states why it is disabled in visible text right above it.
- **Roles**: only Manager and Supervisor reach the builder; the Manager who builds or submits a plan cannot approve it (message on the detail page, §6.4).

### 3.4 SCR-09: Daftar rencana (`/plans`) — filters (FR-012b)
```
+----------------------------------------------------------------------------------+
| Rencana distribusi                                      [+ Rencana baru] (Mgr/Sup) |
| Status [Semua v]  Tanggal rencana [dari][sampai]  Kendaraan [..v]  Supir [..v]    |
| Penyusun [..v]  Kode request [DR-.......]   [Hapus filter]                         |
| Filter aktif: [Status: Menunggu persetujuan x]                                     |
| Menampilkan 12 dari 12 rencana                                                     |
| Kode    Status               Tanggal       Perjalanan  Kendaraan      Penyusun  Peringatan |
| DP-0007 Menunggu persetujuan 14-12-2026    2           B 1234 CD, ...  Siti B.   1 kesalahan? |
| DP-0006 Aktif                13-12-2026    1           B 5678 EF       Doni      -         |
+----------------------------------------------------------------------------------+
```
- URL keys: `status`, `from`, `to`, `vehicle`, `driver`, `builder`, `request`, `cursor`. Manager lands on `status=pending_approval`, shown as an active chip so the default is visible and removable.
- The list shows triage information (date range, vehicles, number of trips, open warnings), not only version and builder. One link per row (the code); no duplicate "Buka" tab stop.
- Empty with filters lists them; empty without filters "Belum ada rencana". Mobile: cards.

### 3.5 SCR-10 / SCR-11: Master lokasi (`/locations`, `/locations/:id`) — FR-008
List
```
+---------------------------------------------------------------------------+
| Lokasi                                              [+ Tambah lokasi] (Super Admin, Supervisor) |
| Cari [kode, nama, kota ..]  Jenis[..v] Wilayah[..v] Status [Aktif v] [Hapus filter] |
| Menampilkan 25 dari 310 lokasi                                            |
| Kode    Nama                 Jenis      Kota      Wilayah  Jendela waktu  Status |
| C-014   PT Maju Jaya         Pelanggan  Surabaya  Jatim    08:00-16:00    Aktif  |
| WH-001  Gudang Utama Gresik  Gudang     Gresik    Jatim    24 jam         Aktif  |
+---------------------------------------------------------------------------+
```
Detail / form (sections): **Identitas** (kode unik, nama, jenis: pelanggan, pemasok, gudang/depot, lokasi proyek, vendor, lainnya; status aktif), **Alamat** (alamat, kota, wilayah, latitude/longitude with "Buka di peta" link), **Kontak & akses** (nama kontak, telepon, jendela waktu default, catatan akses: ukuran kendaraan maks., jam gerbang), **Integrasi** (kode mitra ERP, optional), **Pemakaian** (number of requests using it; link "Lihat request").
- Code unique: inline error "Kode sudah dipakai oleh PT Maju Jaya".
- **Deactivate** (never delete when used): dialog "Nonaktifkan lokasi? Lokasi ini dipakai oleh 14 request. Lokasi nonaktif tidak bisa dipilih di request baru; request lama tidak berubah." [Batal] [Nonaktifkan lokasi]. Delete is offered only when unused, with its own confirmation.
- Manager and Admin have no Lokasi menu entry (CR §3b). A user who opens the URL without edit rights sees the 403 state; Admin reaches locations only through the picker and "Tambah lokasi" on the request form.
- Mobile: list as cards; form single column.

### 3.6 SCR-12: Detail kendaraan (`/fleet/vehicles/:id`) — FR-020, FR-020a
```
+----------------------------------------------------------------------------------+
| < Kendaraan   B 1234 CD   [Tersedia]  [Kesiapan: TIDAK SIAP - KIR habis]          |
| Truk Box 4 ton · Milik sendiri · Depot Gresik                  [Ubah status] [Simpan] |
+----------------------------------------------------------------------------------+
| [Identitas] [Dokumen (2!)] [Kapasitas & perlengkapan] [Kepemilikan] [Riwayat]      |
| (all sections also visible as one scrolling page on mobile; tabs = anchors)        |
+----------------------------------------------------------------------------------+
| IDENTITAS: Plat, Merek, Model, Tahun, Warna, No. rangka, No. mesin, Jenis BBM,     |
|   Odometer terakhir + tanggal, Kelas SIM yang diperlukan, Depot (dari master lokasi), |
|   ID perangkat GPS (opsional), Foto (galeri)                                      |
| DOKUMEN                                                                           |
|  Dokumen        No.          Berlaku sampai   Status                  Berkas       |
|  STNK           B-123/2024   14-12-2027       OK                      stnk.pdf     |
|  KIR            KIR-889      12-12-2026       (x) Habis sejak 12-12-2026  kir.pdf  |
|  Asuransi       POL-777      28-12-2026       (!) Habis dalam 18 hari     asur.pdf |
|  Pajak tahunan  -            03-03-2027       OK                      -            |
|   Legenda: OK = lebih dari 30 hari · (!) amber = 30 hari atau kurang · (x) merah = sudah habis |
| KAPASITAS & PERLENGKAPAN: Kapasitas berat (kg) *, Dimensi bak P x L x T (m)       |
|   (hanya informasi, tidak dicek), Muatan yang boleh diangkut, Perlengkapan        |
| KEPEMILIKAN: Milik sendiri / Sewa / Vendor. Sewa/vendor: nama vendor, no. kontrak, |
|   periode kontrak (dengan status periode seperti dokumen)                         |
| RIWAYAT: perjalanan (kode, tanggal, rencana) dan perubahan status (siapa, kapan, catatan) |
+----------------------------------------------------------------------------------+
| (side/below) Cek ketersediaan: tanggal [..] shift [Pagi v] [Cek]                  |
+----------------------------------------------------------------------------------+
```
- **Expiry display** (FR-020a): amber when the document expires within the warning window (default 30 days, UQ OQ-4) including the expiry day itself ("Habis hari ini" — valid through the expiry date inclusive, as FR-025); red when expired. Every chip has an icon and text; amber text uses `amber-800` on `amber-50`, red `red-800` on `red-50` (contrast at least 4.5:1). The tab label and the page header summarize ("Dokumen (2!)", "Kesiapan: TIDAK SIAP - KIR habis").
- **Kesiapan summary** (header chip): "Siap", "Siap dengan peringatan" (documents in the window), "Tidak siap" (expired document, maintenance/downtime block or retired). The chip names the reason.
- **Capacity**: weight only; the volume field is removed from the form and list. Dimensions are labelled "Informasi saja".
- **Changing status**: "Ubah status" opens a dialog; statuses: Tersedia, Perawatan, Downtime, Pensiun. A note is required for Perawatan and Downtime (period dates) and **required when clearing Downtime** ("Catatan wajib saat mengaktifkan kembali"); only Supervisor can clear downtime (Super Admin edits master data but not readiness). Setting "Pensiun" asks for confirmation. Clearing downtime notifies the Manager (toast: "Downtime dihapus. Manager diberi tahu.").
- **Document edit audit**: editing an expiry date shows the line "Perubahan tanggal berlaku dicatat di log audit." If the vehicle is on a trip within 7 days, a warning appears before saving: "Kendaraan ini dipakai perjalanan dalam 7 hari. Manager akan diberi tahu."
- **Vehicle list** (`/fleet/vehicles`): columns Plat/jenis, Kepemilikan, Depot, Muatan maks. (kg), Muatan yang boleh diangkut, Dokumen (worst chip: "OK", "KIR habis dalam 12 hari", "STNK habis"), Status. The volume column is removed. Filters (URL): `q` (plat, merek), `status`, `ownership`, `type` (select from existing types), `depot`, `readiness` (siap / peringatan / tidak siap). Empty states as on other lists.
- Read-only roles (Manager, Admin) see all fields; fields marked internal (no. rangka, no. mesin) are shown; no edit controls.

### 3.7 SCR-13: Supir & kru (`/fleet/crew`, `/fleet/crew/:id`) — FR-021
```
+---------------------------------------------------------------------------+
| Supir & kru                                         [+ Tambah kru] (SA, Sup) |
| Peran [Semua | Supir | Kernet]  Status [Aktif | Nonaktif | Semua]  Cari [...] |
| Nama     Peran   Telepon*   SIM (kelas, berlaku s/d)        Akun aplikasi  Status |
| Andi     Supir   0812..     B2 · 18-12-2026 (!) habis 9 hari  Terhubung      Aktif  |
| Joko     Kernet  0813..     -                                 Belum terhubung Aktif |
| (*) Telepon, no. KTP dan nomor SIM hanya terlihat oleh Super Admin dan Supervisor.  |
+---------------------------------------------------------------------------+
```
Detail sections: **Identitas** (nama, peran supir/kernet, no. KTP, telepon, foto), **SIM** (supir only: kelas, nomor, berlaku sampai, same chip rules as vehicle documents), **Ketidaktersediaan** (table of periods: dari, sampai, alasan: cuti/sakit/lainnya; add and remove with confirm; overlapping periods refused "Periode tumpang tindih dengan cuti 14-12 s/d 16-12"), **Akun aplikasi** (link to a user login; "Wajib untuk memakai aplikasi. Kernet eksternal tanpa akun dicatat oleh supir."; status "Belum terhubung — tidak bisa memakai aplikasi"), **Status** (aktif/nonaktif with confirm).
- Manager and Admin see name, role, SIM expiry status (chip only), availability and linked-login state, but not KTP, phone, SIM number (default, UQ-3; matches the SECURITY-PLAN PII rule used today for phone and licence).
- Inactive rows use text color at least `slate-600` plus a "Nonaktif" badge (UXR-008).

### 3.8 SCR-14: Jadwal armada (`/schedule`) — FR-024
```
+-------------------------------------------------------------------------------------+
| Jadwal armada                         Tampilan [Hari | Minggu]   [< 14-20 Des 2026 >] [Hari ini] |
| Jenis kendaraan[..v] Kepemilikan[..v] Depot[..v] Kesiapan[..v] Peran kru[..v] [Hapus filter] |
| Bentrok: 1 merah, 1 amber  [Lihat daftar bentrok]            Legenda: [solid] Terjadwal  [garis putus] Sementara (draft)  [arsir] Terblokir  [!] Bentrok |
+-------------------------------------------------------------------------------------+
|                    Sen 14        Sel 15        Rab 16 ...                            |
|                    P   S   M     P   S   M     P   S   M      (P=Pagi S=Siang M=Malam) |
| KENDARAAN                                                                           |
| B 1234 CD  Truk    [DP-001 T1 ]  .   .         [//Perawatan//]                       |
|            (tumpang) [ DP-002 T1 (sementara) ] <- amber [!] Bentrok sementara         |
| B 5678 EF  Van     .  [DP-003 T2]                                                    |
| SUPIR                                                                               |
| Andi       [DP-001 T1 ]  [########## Cuti ##########]                                |
| KERNET                                                                              |
| Joko       [DP-001 T1 ] [ DP-004 T1 ] both solid (approved) <- red [x] Bentrok       |
| Budi       [DP-005 T1 (draft)] [DP-006 T1 (draft)] <- amber [!] Bentrok sementara    |
+-------------------------------------------------------------------------------------+
```
- **Rows**: three groups (Kendaraan, Supir, Kernet), collapsible, filtered by FR-024b (date range, vehicle type, ownership, depot, readiness status, crew role). Visible to all four roles, read-only (no drag, no edit; each block links to the plan).
- **Block styles** (never color alone): **solid** fill with plan and trip code for trips of submitted or approved plans; **tentative** (draft plans, APR-0007): dashed border, lighter fill, text "Draft" or "Sementara"; **blocked**: diagonal hatch, text names the reason (Perawatan, Downtime, Cuti, Tidak siap: KIR habis). Clash markers (FR-024a, SYSTEM-FLOW §7.1 item 7): **red** outline with the icon [x] and the word "Bentrok" **only when both bookings are committed** (submitted or approved plans); **any overlap involving a draft (tentative) booking is amber** with [!] and "Bentrok sementara", including a solid-versus-draft overlap. The overlap is shown in the same cell with both blocks stacked. **Who decides**: clash flags and their colour come from the server (availability service) in the schedule response; the client only draws blocks and markers and never computes overlaps.
- **Clash details**: select a block or the marker to open a side panel (focus moves in, Escape closes): "Bentrok: B 1234 CD pada 14-12-2026 shift Pagi. DP-001 / Perjalanan 1 (Aktif) [Buka rencana] dan DP-002 / Perjalanan 1 (Draft) [Buka rencana]." Both trips are named and linked.
- **Keyboard / screen reader**: the board is a grid (`role="grid"`) with one tab stop and arrow-key navigation between cells; Enter opens the panel; each cell has an accessible name ("B 1234 CD, 14 Desember, Pagi: DP-001 Perjalanan 1, terjadwal, bentrok dengan DP-002"). **Tampilan daftar** toggle gives a table of the same data (resource, date, shift, plan, status, clash) and a "Bentrok" table, which is also the default on screens narrower than 768 px.
- **States**: loading skeleton rows with `role="status"`; empty "Tidak ada perjalanan pada rentang ini." plus the filters in effect; error Alert [Coba lagi]; partial data (one source failed) shows a banner "Data kru tidak dapat dimuat. Jadwal kendaraan tetap ditampilkan."
- **Handoff to planning**: in the builder, the plan check names a clash with the same sentence and a link "Lihat di jadwal armada".

### 3.9 SCR-15: ERP sync status (banner, origin badge, log) and SCR-19: Koneksi ERP
Banner (appears below the page header on Daftar request, Antrian, Rencana, Sinkronisasi ERP; visible to all four roles). Dismissal is per session and returns on the next failure.

| State | Banner (Indonesian) | Style |
|---|---|---|
| OK, nothing to say | not shown (the ERP page shows "Terakhir berhasil 14:30") | — |
| Running | "Sinkronisasi ERP sedang berjalan..." | info, `role="status"` |
| Last run failed | "Sinkronisasi ERP terakhir gagal (14:30): ERP tidak dapat dihubungi. Request manual dan perencanaan tetap bisa dilakukan." [Sync sekarang] (Admin, Manager) [Lihat log] | warning (amber) with icon, `role="alert"` once |
| Partial | "Sinkronisasi 14:30 selesai dengan 3 dokumen gagal. Dokumen lain sudah masuk." [Lihat log] | warning |
| ERP warning on a request | "Dokumen ERP SO-1001 dibatalkan di ERP. Putuskan: batalkan request atau pertahankan." in the detail page | warning; the actions "Batalkan request" and "Pertahankan request" are offered to Supervisor and Manager (default, UQ-9); Admin sees the warning only |
| Mock mode | permanent chip "Mode simulasi (mock ERP)" on the ERP page | info |

ERP log page (`/erp-sync`)
```
+------------------------------------------------------------------------+
| Sinkronisasi ERP        Terakhir berhasil: 14:30 · Jadwal: tiap 15 menit |
|                                    [Sync sekarang] (Admin, Manager)     |
| Mulai        Selesai   Dibaca Dibuat Diperbarui Dilewati Gagal  Status    |
| 14:30        14:31     12     3      2          6        1      Selesai, 1 gagal [v] |
|   > SO-2 : data tidak valid (berat kosong)                              |
| 14:15        14:15     0      0      0          0        0      Gagal: ERP tidak dapat dihubungi |
+------------------------------------------------------------------------+
```
- "Sync sekarang" while a run is active is disabled with the visible reason "Sinkronisasi sedang berjalan". Result toast: "Sinkronisasi selesai: 3 dibuat, 2 diperbarui, 1 gagal." 429 or lock refusals use the §6.3 messages.
- Origin badge and "Perlu dilengkapi" chip as in SCR-02a. The detail page of an ERP request shows "Sumber: ERP · SO-1001 · revisi 2".
- **SCR-19 Koneksi ERP** (`/admin/settings`, Super Admin only): endpoint URL, authentication, credentials (write-only: shown as "Tersimpan" with [Ganti]; never displayed), schedule interval, mapping table (SO to DLV, PO to PUP), [Tes koneksi] with a result message, "Mode simulasi" toggle labelled with its consequence ("Memakai data contoh, bukan ERP sebenarnya"). Saving changes asks for confirmation.

### 3.10 SCR-16: Readiness warnings and loading check
Where warnings appear (one component, `ReadinessWarning`: icon + severity word + sentence + link):
| Place | Severity | Example text |
|---|---|---|
| Builder: vehicle/crew pickers, trip card, plan check | Error: document expired, block, inactive, on leave. Warning: expiring within the window | "KIR B 1234 CD habis 12-12-2026" (error); "STNK B 1234 CD habis dalam 18 hari (01-01-2027)" (warning); "SIM Andi habis 18-12-2026" |
| Validate / submit / approve dialogs | Same, blocks submit on error | "Rencana tidak dapat diajukan: 1 kesalahan kesiapan" |
| Vehicle and crew detail and list | Chip | SCR-12, SCR-13 |
| Notification list (Supervisor, Manager; bell in the header) | Warning from the daily re-check (FR-025b) | "Perjalanan DP-001/T1 (20-12-2026): SIM Andi habis 18-12-2026. Perjalanan tidak dapat dimulai sampai rencana diubah." [Buka rencana] |
| Plan detail, trip card | Warning/error | Same sentence plus the state of check-in/checklist when known |

Loading check (CR v0.3.1): required for every trip carrying any cargo class **except `general` and `fragile`**. Only a Supervisor who did not create, edit or submit the plan can record it. Manager and Super Admin see the result read-only (no button; text "Hanya Supervisor lain yang dapat mencatat pemeriksaan muat."). On the plan detail trip card:
```
| Pemeriksaan muat (wajib untuk muatan selain umum/rapuh)              |
|  [ ] Tabung terikat dan rak terpasang   [ ] Segel/katup tertutup      |
|  [ ] APAR dan P3K ada                   Catatan [........]            |
|  [Catat pemeriksaan muat]    Dicatat oleh: belum                      |
```
If the viewer built, edited or submitted the plan, the control is disabled and states "Anda ikut menyusun rencana ini. Pemeriksaan muat harus dicatat Supervisor lain." Result is visible to the Supir (SCR-24).
- **Clear Downtime** dialog: note required, "Catatan wajib" inline error, confirm button "Hapus downtime", result toast, Manager notified (see SCR-12).

### 3.11 SCR-17: Pengguna & peran (`/admin/users`) — Super Admin
```
+--------------------------------------------------------------------------+
| Pengguna & peran                                       [+ Tambah pengguna] |
| (!) Hanya 1 akun Manager aktif. Persetujuan rencana dan perubahan peran butuh minimal 2. |
| Cari [nama/email]  Peran[..v]  Status[Aktif v]                            |
| Nama         Email           Peran                                  Status |
| Rina         rina@..         [Admin]                                Aktif  |
| Siti B.      siti@..         [Supervisor] [Admin]                   Aktif  |
| Doni         doni@..         [Manager]  (Menunggu: tambah Super Admin) Aktif |
+--------------------------------------------------------------------------+
Detail pengguna: /admin/users/:id
| Peran web:  [ ] Super Admin* [ ] Manager* [ ] Supervisor [ ] Admin        |
| Peran aplikasi lapangan: [ ] Supir [ ] Kernet   (kru harus terhubung ke data kru) |
| * butuh konfirmasi Super Admin lain                                       |
| [Simpan perubahan peran]   (disabled for your own account: "Anda tidak dapat mengubah peran sendiri") |
```
- Role chips show text names; pending four-eyes changes appear as a text chip "Menunggu konfirmasi".
- **Own account**: role checkboxes disabled with the visible reason.
- **Changes not needing a second person** (Supervisor, Admin, Supir, Kernet): confirmation dialog "Ubah peran Rina? Tambah: Supervisor. Perubahan dicatat di log audit dan Manager serta semua Super Admin diberi tahu." [Batal] [Ubah peran].
- **Four-eyes also applies to removal and deactivation**: unticking Manager or Super Admin, and deactivating a user who holds either role, go through SCR-18 (second Super Admin confirms) exactly like a grant; the dialog text names the action ("Cabut peran Manager dari Doni", "Nonaktifkan Doni (Manager)").
- **Deactivate user**: dialog states consequences ("Pengguna tidak bisa masuk; sesi aktif dicabut"); a user left without any role is flagged "Tanpa peran (nonaktifkan?)".
- **Go-live check banner** (warning): fewer than two active Manager accounts or two active Super Admin accounts (OQ-11).

### 3.12 SCR-18: Four-eyes confirmation (Super Admin / Manager grants, removals and deactivation)
Step 1 — request (Super Admin A):
```
+--------------------------------------------------------+
| Minta konfirmasi perubahan peran                       |
| Pengguna: Doni  Perubahan: + Manager                   |
| Alasan *  [................................] (min. 10 karakter) |
| Perubahan ini baru berlaku setelah Super Admin lain    |
| mengonfirmasi. Anda tidak dapat mengonfirmasinya sendiri. |
| [Batal]                          [Kirim untuk konfirmasi] |
+--------------------------------------------------------+
```
Result: toast "Menunggu konfirmasi Super Admin lain." and the user row shows "Menunggu konfirmasi".

Step 2 — confirm (Super Admin B, `/admin/role-requests`):
```
| Permintaan perubahan peran                                         |
| Doni: + Manager   diminta oleh Super Admin A, 10-12-2026 14:05     |
| Alasan: "Pengganti Manager yang cuti panjang"                      |
| Peran saat ini: Supervisor                                          |
|          [Tolak]                          [Konfirmasi perubahan]    |
```
- The requester sees the item but the buttons are disabled with "Anda yang mengajukan; Super Admin lain harus mengonfirmasi."
- Confirm opens a final dialog: "Berikan peran Manager kepada Doni? Doni dapat menyetujui rencana. Manager dan semua Super Admin akan diberi tahu." [Batal] [Berikan peran Manager]. Reject requires a reason.
- If the target is the confirmer (nobody changes their own roles): refused with "Anda tidak dapat mengubah peran sendiri."
- Only one Super Admin active: the request is blocked with "Perlu minimal 2 Super Admin aktif untuk mengubah peran Super Admin atau Manager."
- Pending requests expire after 7 days (default, UQ-4) and show "Kedaluwarsa".
- Every step is recorded in the audit log; the Manager is notified of every role change.

### 3.13 Field app (PWA) — SCR-20..26 (Supir and Kernet)
**Delivery note**: the PWA is the largest slice of the work and is to be split: first the shell, login, install, trip list, trip detail and offline queue (SCR-20, 21, 26); then check-in, checklist and start/finish (SCR-22..24); then stop events with photo and signature (SCR-25).

Surface: installable PWA, 360 px wide, large targets (minimum 44 x 44 px, 8 px spacing), bottom action bar, one primary action per screen. Header on every screen: page title, **connection chip** ("Online" / "Offline") and **"Belum terkirim: N"** (N events waiting; text, with an icon). Accessible: all controls are native elements; high contrast (minimum 4.5:1; 7:1 for the primary button text).

Install: a dismissible banner on first login "Pasang aplikasi DMS di layar utama" [Pasang] [Nanti].

**SCR-20 Perjalanan saya** (`/app/trips`)
```
+-------------------------------+
| Perjalanan saya   [Online] [Belum terkirim: 0] |
| [Hari ini] [Mendatang]        |
+-------------------------------+
| DP-0007 / T1                  |
| 14-12-2026 · Pagi · 06:00     |
| B 1234 CD · 3 titik singgah   |
| Peran Anda: Supir             |
| [Check-in dibuka 03:00]  >    |
+-------------------------------+
| DP-0009 / T2   Mendatang      |
+-------------------------------+
| [Muat ulang]                  |
```
- Each user sees only assigned trips. Empty: "Tidak ada perjalanan hari ini." Loading skeleton; error "Perjalanan tidak dapat dimuat" [Coba lagi]; offline shows the last loaded list with "Data terakhir diperbarui 05:40 (offline)".
- A trip card shows a readiness chip: "Check-in belum dibuka", "Perlu check-in", "Checklist belum diisi", "Siap berangkat", "Berjalan", "Selesai".

**SCR-21 Detail perjalanan** (`/app/trips/:id`)
```
+-------------------------------+
| < DP-0007 / T1   [Menunggu check-in] |
| B 1234 CD · Berangkat 06:00   |
| Supir: Andi    Kernet: Joko   |
+-------------------------------+
| LANGKAH                       |
| 1 Check-in kru       (Andi v, Joko -) |
| 2 Checklist kendaraan (belum) |
| 3 Pemeriksaan muat   (belum; muatan selain umum/rapuh) |
| 4 Mulai perjalanan   (terkunci) |
+-------------------------------+
| TITIK SINGGAH                 |
| 1 Ambil · Gudang Utama Gresik |
|   10 tabung oksigen (600 kg)  |
|   Kontak: Pak Hendra [Telepon] [Buka peta] |
| 2 Antar · PT Maju Jaya        |
|   7 tabung oksigen            |
| ...                           |
+-------------------------------+
```
- Stops in order with cargo including cylinder counts, contact (telephone link) and a map link. No commercial data and no other crew's trips (NFR-004). Opening someone else's trip by link: "Perjalanan tidak ditemukan" (404 state, [Kembali ke daftar]).
- The "Langkah" list shows which gate is open and why a locked step is locked, in text.

**SCR-22 Check-in**
```
+-------------------------------+
| Check-in                       |
| Dibuka 3 jam sebelum berangkat (03:00) |
|  [        CHECK-IN        ]   |
| Kru: Andi (Supir) - sudah 05:12 |
|      Joko (Kernet) - belum     |
| [ ] Check-in untuk Kernet tanpa akun: [Pilih kernet v] |
+-------------------------------+
```
- Before the window: button disabled, text "Check-in dibuka pukul 03:00".
- After: "Check-in tercatat 05:12" (toast + status). A second tap: "Anda sudah check-in pukul 05:12" (no-op, no error).
- External helper without login: the Supir checks them in; the record shows "dicatat oleh Andi untuk Joko".
- Offline: the check-in is queued ("Tersimpan di perangkat — belum terkirim").

**SCR-23 Checklist sebelum berangkat** (Supir only)
```
+-------------------------------+
| Checklist kendaraan B 1234 CD |
| Ban                    (o) Baik ( ) Bermasalah  [KRITIS] |
| Rem                    (o) Baik ( ) Bermasalah  [KRITIS] |
| Lampu                  ( ) Baik (o) Bermasalah           |
|   Catatan * [lampu kiri mati] [Foto (opsional)]          |
| Oli/pendingin ... APAR ... P3K ... Rak & tali tabung ... Dokumen di kendaraan |
| [Kirim checklist]              |
+-------------------------------+
```
- Items are the draft list from OQ-3 (tyres, brakes, lights, oil/coolant, APAR (fire extinguisher), cylinder rack and straps, P3K, documents on board; fire extinguisher and APAR are one critical item, PO decision 2026-12-12); critical flag per item from OQ-3 shown as text "Kritis".
- Failed item requires a note. Non-critical failure: warning dialog "Item tidak kritis bermasalah dicatat. Anda tetap dapat berangkat." [Lanjut].
- Failed **critical** item: blocking full-screen state "Kendaraan tidak layak jalan. Supervisor sudah diberi tahu. Perjalanan tidak bisa dimulai sampai rencana diubah." with [Hubungi Supervisor]; the vehicle goes to Downtime on the server. Offline: the queued checklist shows "Menunggu terkirim; status kendaraan akan diperbarui saat tersambung".
- The Kernet does not see this screen ("Hanya supir yang mengisi checklist").

**SCR-24 Mulai dan selesaikan perjalanan**
```
+-------------------------------+
| Mulai perjalanan               |
| Syarat:                        |
|  [v] Check-in Andi             |
|  [x] Kernet Joko belum check-in |
|  [v] Checklist kendaraan       |
|  [x] Pemeriksaan muat belum dicatat (muatan selain umum/rapuh) |
|  [   MULAI PERJALANAN   ] (disabled until all ticked) |
+-------------------------------+
```
- The button is disabled with every unmet condition listed in text. If the server refuses at the moment of tapping: "Kernet Joko belum check-in" (exact message from the server).
- **Kernet**: the screen shows "Hanya supir yang dapat memulai perjalanan" and no start/finish button. If forced (403): the same sentence.
- **Finish**: enabled when every stop has a result; confirmation dialog "Selesaikan perjalanan? Semua titik singgah sudah dicatat." [Belum] [Selesaikan perjalanan]. With unsent events: "Masih ada 2 data belum terkirim. Perjalanan ditandai selesai di perangkat dan dikirim saat tersambung."
- Offline start: queued with the client time; if the server later rejects it (plan changed, vehicle Downtime) a **conflict card** appears (SCR-26).

**SCR-25 Titik singgah (stop events)**
```
+-------------------------------+
| Titik 2 dari 3 · Antar         |
| PT Maju Jaya, Jl. ...  [Buka peta] [Telepon] |
| [  TIBA  ]   Tiba 09:35        |
| Jumlah diterima (aktual)       |
|  Oksigen   rencana 7  aktual [ 7 ] tabung |
| Hasil  (o) Selesai ( ) Sebagian ( ) Gagal ( ) Ditunda |
| Alasan (wajib jika bukan Selesai) [Pilih alasan v] [Catatan] |
| Foto bukti   [Ambil foto] [Pilih dari galeri]   2 foto |
| Tanda tangan penerima [Tanda tangan] [Hapus]  [ ] Penerima menolak tanda tangan |
| [  BERANGKAT  ]                |
| [Simpan titik singgah]         |
+-------------------------------+
```
- Actions record time (client time) and who did it; Supir and Kernet can both record stop evidence; start and finish are Supir only.
- Quantities: whole numbers for cylinders; mismatch with plan is allowed but needs the result "Sebagian" and a reason. Mismatch message: "Jumlah aktual berbeda dari rencana (7). Pilih hasil Sebagian dan beri alasan."
- Photo: camera first, file fallback; size/type limits per ADR-0006 with the message "Foto terlalu besar. Ambil ulang atau pilih foto lebih kecil." (limit value to be filled from ADR-0006). A photo that fails to upload keeps its event queued and shows "Foto belum terkirim — akan dicoba lagi".
- Signature: canvas with clear button; the option "Penerima menolak tanda tangan" with a required reason is the accessible alternative.
- Each action saves locally at once ("Tersimpan di perangkat") and sends when online.

**SCR-26 Antrian offline dan konflik** (`/app/queue`, opened from the "Belum terkirim" chip)
```
+-------------------------------+
| Belum terkirim: 3             |
| [Kirim sekarang]              |
| 05:12 Check-in            Menunggu |
| 09:35 Tiba, titik 2       Menunggu |
| 09:36 Foto titik 2        Gagal unggah - akan dicoba lagi |
| 06:01 Mulai perjalanan    KONFLIK   |
|  Ditolak server: rencana berubah 12-12-2026 08:10. Hubungi Supervisor. |
|  [Mengerti]  [Hubungi Supervisor]   |
+-------------------------------+
```
- The counter in the header always equals the number of events not yet accepted by the server. A conflict is never dropped silently: it stays until the user taps "Mengerti", then moves to "Riwayat" (read-only).
- **Session expired**: "Sesi berakhir. Masuk lagi untuk mengirim 3 data. Data Anda aman." The login keeps the queue (FR-046c).
- **Logout with unsent data**: dialog "Masih ada 3 data belum terkirim. Keluar akan menghapus data di perangkat ini." [Tetap di aplikasi] [Keluar dan hapus] (IndexedDB wiped on logout, FR-046d).
- **Server wins**: each event is shown with the outcome in text: Diterima / Diabaikan (sudah tercatat) / Konflik.

### 3.14 SCR-27 (note): Plan detail additions
Plan detail (`/plans/:id`) keeps its layout (progress steps, who did what, actions, tabs Plan / Permintaan perubahan / Versi) with these changes: Indonesian labels (§7); the action wording is one set (Setujui, Kembalikan ke penyusun, Batalkan rencana; no mixed "Reject"/"Send back"); the action tabs use arrow-key navigation; the readiness warnings and loading check (SCR-16) appear on each trip card; native browser validation bubbles are replaced by inline messages (§6.1).

## 4. Component and State Notes
- Shared components (existing React): `Layout`, `PageHeader`, `Card`, `Badge`, `StatusBadge`, `PriorityBadge` (no emergency badge any more), `Alert`, `EmptyState`, `Loading`, `Pagination`, `Steps`, `Details`, `Segmented`.
- Implementation preferences (frontend): dialogs use the native `<dialog>` element (`showModal()` gives focus trap, Escape and inert background); the `Combobox` uses a free headless library (for example Downshift or Headless UI) following the ARIA combobox pattern, not a hand-built widget. Drag and drop stays native HTML5.
- New components specified here: `FilterBar` (chips, count, clear all, URL sync; used by SCR-02a, 03, 09, 10, 12, 13, 14), `Combobox` (location, department, user), `ConfirmDialog`, `Toast`, `ErrorBoundary`, `FormErrorSummary`, `FieldError`, `ExpiryChip`, `ReadinessWarning`, `OriginBadge`, `SyncBanner`, `CylinderGroup` / `CylinderCard`, `MoveCountForm`, `ScheduleGrid` and `ScheduleBlock`, `RoleChip`, `OfflineChip`, `EventQueueItem`, `SignaturePad`, `PhotoCapture`.
- Status vocabulary (Indonesian labels; codes unchanged):
  - Request: `draft` Draft · `in_review` Menunggu validasi · `validated` Siap direncanakan · `revision` Dikembalikan · `rejected` Ditolak · `planned` Terencana · `in_progress` Berjalan · `reconciliation` Rekonsiliasi · `closed` Selesai · `cancelled` Dibatalkan. ERP incomplete request: chip "Perlu dilengkapi" next to `draft`. The `submitted` status is retired (migrated to `in_review`, CR §3a).
  - Plan: `draft` Draft · `pending_approval` Menunggu persetujuan · `active` Aktif · `superseded` Digantikan · `cancelled` Dibatalkan.
  - Vehicle: Tersedia · Dipakai (assigned) · Perawatan · Downtime · Pensiun.
  - Trip: Direncanakan · Ditugaskan · Berjalan · Selesai · Dibatalkan.
  - Schedule block: Terjadwal · Sementara · Terblokir · Bentrok.
- Notifications: in-app and email (as v0.1); WhatsApp/push stay deferred (paid-channel approval needed).

## 5. Responsive and Accessibility

### 5.1 Responsive
| Surface | Breakpoints and behaviour |
|---|---|
| Web desktop (1024 px and up) | Fixed 256 px sidebar, content max 1280 px, two-column builder (pool + trips, check panel sticky) |
| Web tablet (768-1023 px) | Drawer menu; builder stacks pool above trips; tables scroll horizontally inside their card only |
| Web phone (below 768 px) | Lists become cards; filter bar becomes a "Filter (N)" sheet; the schedule board opens in the list view; forms are single column |
| PWA (360 px and up, up to 480 px designed) | One column, bottom action bar, 44 px targets, 16 px minimum body text |
| Reflow | Everything works at 320 px width and 400% zoom without two-direction scrolling, except the schedule grid, which offers the list alternative |

### 5.2 Accessibility notes (target: WCAG 2.2 AA, decided by the coordinator; UQ-1 closed)
1. **Colour is never the only signal**: status, expiry (amber/red), clash, tentative, required and error states always add an icon and text, and the schedule board adds patterns (dashed, hatched). The legend is visible text.
2. **Contrast (1.4.3, 1.4.11)**: text 4.5:1 and UI components 3:1. Do not use `slate-400` for text or placeholders (about 2.6:1 on white); minimum for secondary text is `slate-600`, hints `slate-600` at 12 px or larger. Amber and red chips use the 700-800 text tone on 50 background.
3. **Keyboard (2.1.1, 2.1.2, 2.4.7)**: every function has a keyboard path: drag-and-drop has the select + "Pindahkan N" path; the schedule grid uses arrow keys; tabs use arrow keys (roving tabindex); dialogs trap focus and return it; visible focus ring on all controls (already in `index.css`).
4. **Forms (1.3.1, 3.3.1, 3.3.2, 3.3.3, 4.1.3)**: every input has a visible label (placeholders are examples only); required fields use text ("wajib") besides `*`; errors appear inline with `aria-describedby` and `aria-invalid`, plus a summary whose links focus each field; the summary receives focus after a failed submit; success and status messages use `role="status"`, errors `role="alert"`.
5. **Names (2.5.3, 4.1.2)**: the accessible name of a control starts with its visible text ("Validasi DR-0102" for a button that reads "Validasi").
6. **Dynamic content (4.1.3)**: filter result counts, drag/move results, sync results, offline counter changes use polite live regions; the urgent reason field appearing is announced.
7. **Tooltips (1.4.13)**: information a user needs (why a button is disabled, what a status means) is visible text or reachable by keyboard and touch, not only a `title` attribute.
8. **Target size**: 44 x 44 px minimum in the PWA; web icon buttons at least 24 x 24 px with 8 px spacing (2.5.8 in 2.2).
9. **Dragging (2.5.7 in 2.2)**: a single-pointer alternative exists for all dragging (the select/form path).
9a. **Focus not obscured (2.4.11)**: sticky bars (the bottom selection bar, the form action bar, the plan-check panel) must never hide the focused control: `scroll-padding-top` and `scroll-padding-bottom` on the scroll container equal to the sticky bar heights (including the PWA bottom action bar), and the sticky bars are not taller than 25 percent of the viewport on phones.
9b. **Redundant entry (3.3.7)**: data already entered in the same flow is not asked again (department and requester are remembered per draft; the stop contact comes from the location master; the ERP-supplied fields are prefilled).
9c. **Accessible authentication (3.3.8)**: the password field allows paste and password managers (`autocomplete="current-password"`, no `onpaste` blocking) and has a show-password control; no cognitive test (no CAPTCHA of puzzles or transcription).
10. **Time and sessions (2.2.1)**: the offline PWA never times out unsent data; a session expiring on the web shows a message and returns to the same page after login (§6.3). Toasts that carry errors do not auto-dismiss.
11. **Language and titles (3.1.1, 2.4.2)**: `lang="id"`, a unique `<title>` per page ("Daftar request · DMS"); focus moves to the page heading after navigation in the single-page app.
12. **Responsive and zoom (1.4.4, 1.4.10)**: no horizontal scrolling at 320 px (tables inside a scroll region excepted); text can be resized to 200%.
13. **Media and images**: photo evidence thumbnails have alternative text "Foto bukti 1 titik singgah 2"; the signature has a text equivalent ("Tanda tangan diterima oleh ...").
14. **Testing**: the QA a11y criteria are the items above; automated axe checks run in Playwright, and the manual pass uses keyboard-only and a screen reader on SCR-01, 03, 14, 20-26 before Gate S4 sign-off.

## 6. Global Error and Warning Patterns (CR-09; NFR-008, NFR-009, NFR-010)

### 6.1 Feedback components
| Need | Component | Behaviour |
|---|---|---|
| Field problem | Inline `FieldError` under the field, red text with an icon, plus field border | Appears on blur and on submit; `aria-describedby`; cleared when fixed |
| Form problem | `FormErrorSummary` on top | "Periksa kembali 3 isian di bawah" with links; focus moves to it; the user's input is kept |
| Server result (success) | `Toast` (bottom right on web, top on PWA), 5 s | Polite live region; has a close button; "Draft tersimpan", "Rencana DP-0007 diajukan" |
| Server result (error/warning needing a decision) | `Alert` banner in place | Persistent until dismissed or fixed; offers the next action |
| Destructive or irreversible action | `ConfirmDialog` | Title states the action and object; body states the consequence; buttons are verbs ("Batalkan rencana", not "OK"); the safe option is first and default |
| Soft condition | `Warning` chip or banner (amber) | Always visible where it matters (§6.5) |
| Rendering crash | `ErrorBoundary` | Full-page card "Terjadi kesalahan pada tampilan" [Muat ulang halaman] [Ke beranda]; the technical id is shown small for support; nothing else is shown |
| List/board | Loading, empty, error | Loading: skeleton with `role="status"` "Memuat..."; empty: icon + sentence + next action; error: `Alert` + [Coba lagi] |

Never shown to users: raw exceptions, stack traces, HTTP status text, English API messages, `error.message` of unknown origin. Unknown errors map to the generic 5xx text and carry a reference code the user can quote.

### 6.2 Which confirmation dialogs exist
Batalkan rencana; Kembalikan/Tolak request or rencana (reason required, at least 5 characters, inline error "Alasan minimal 5 karakter"); Nonaktifkan lokasi, kendaraan, kru, pengguna; Pensiunkan kendaraan; Hapus lampiran/foto; Ubah peran; Berikan peran Super Admin atau Manager (four-eyes); Hapus downtime; Selesaikan perjalanan; Keluar dengan data belum terkirim; Buang perubahan yang belum disimpan; Ganti kredensial ERP. The browser-native `confirm()` is not used.

### 6.3 HTTP and network states (exact Indonesian messages)
| Condition | Where it appears | Message | Action |
|---|---|---|---|
| **401** session invalid or expired | Redirect to `/login` with a notice above the form; the intended page is remembered and restored after login. On the login form itself a 401 is a wrong credential, shown inline and never redirects | "Sesi Anda berakhir. Silakan masuk kembali." / (wrong credentials) "Email atau kata sandi salah." | [Masuk] |
| **403** | Full-page state for a URL; toast for an action | "Anda tidak punya akses" + second line "Hubungi Super Admin jika Anda memerlukannya." | [Kembali] |
| **404** | Not-found state in the page area (menu stays) | "Data tidak ditemukan" + "Tautan mungkin salah atau data sudah dihapus." (PWA trip: "Perjalanan tidak ditemukan") | [Kembali ke daftar] |
| **409** | Banner on the page, inline on a dialog | "Data sudah diubah orang lain, muat ulang" | [Muat ulang]; the user's unsaved edits are kept visible in a copy panel until reload |
| **422** | Inline under each field plus summary | field messages from the API in Indonesian, summary "Periksa kembali isian yang ditandai" | focus first invalid field |
| **429** | Toast (login: inline) | "Terlalu banyak percobaan, coba lagi dalam {N} detik" with a live countdown; the button is disabled until 0 | auto-enable |
| **5xx** | Banner above the page content | "Terjadi gangguan pada server. Data Anda tidak hilang. Coba lagi." (+ reference code) | [Coba lagi]; GET requests retry with backoff up to 3 times first |
| **Network loss** (web) | Persistent banner | "Tidak ada koneksi internet. Perubahan belum tersimpan." | [Coba lagi]; clears itself when the connection returns |
| **Network loss** (PWA) | Offline chip, not an error | "Offline — data disimpan di perangkat dan dikirim saat tersambung" | none needed |
| **Timeout** (above 30 s) | As 5xx | "Server terlalu lama menjawab. Coba lagi." | [Coba lagi] |

### 6.4 Domain messages (examples; the full catalogue lives in API-SPEC, NFR-011)
| Code or rule | Message |
|---|---|
| `URGENT_REASON_REQUIRED` | "Alasan urgent wajib diisi (min. 10 karakter)" |
| `URGENT_REASON_TOO_LONG` | "Alasan urgent maksimal 500 karakter" |
| Evidence missing (memo) | "Lampirkan memo sebagai bukti" |
| Evidence missing (email) | "Lampirkan email sebagai bukti" |
| SoD, entered | "Anda tidak dapat memvalidasi request yang Anda entry sendiri" |
| SoD, completed | "Anda tidak dapat memvalidasi request yang Anda lengkapi sendiri" |
| Plan approval by builder | "Anda ikut menyusun atau mengajukan rencana ini, jadi Manager lain yang harus menyetujuinya" |
| `VEHICLE_DOCUMENT_EXPIRED` | "KIR B 1234 CD habis 12-12-2026" |
| `CREW_DOCUMENT_EXPIRED` | "SIM Andi habis 18-12-2026" |
| `CAPACITY_EXCEEDED` | "Muatan melebihi kapasitas: 4.001 dari 4.000 kg" |
| `QTY_MISMATCH` | "Jumlah di perjalanan tidak sama dengan permintaan (7 dari 10 tabung)" |
| `WEIGHT_MISSING` | "Berat belum diisi untuk DR-0102 — kapasitas tidak bisa dicek" |
| Move more than remains | "Sisa hanya 2 tabung" |
| Helper starts the trip | "Hanya supir yang dapat memulai perjalanan" |
| Crew not checked in | "Kernet Joko belum check-in" |
| Role self-change | "Anda tidak dapat mengubah peran sendiri" |
| ERP incomplete | "Lokasi pemasok belum ada di master lokasi" |

### 6.5 Warnings (never silent, NFR-010)
| Soft condition | Where | Style |
|---|---|---|
| Deadline at risk | Request row and plan trip card: "Berisiko terlambat: tiba 15:40, batas 14:00" | amber chip + sentence |
| Tentative booking | Builder, schedule board: "Dipakai juga di draft DP-002" | amber, dashed |
| Document expiring | Vehicle/crew chips, builder pickers, daily re-check list | amber |
| ERP sync failed | Banner (SCR-15) | amber banner |
| Unsynced offline events | PWA header chip and queue (SCR-26) | amber chip with number |
| Weight missing on entry | SCR-01 line warning | amber text |
| Fewer than two Managers / Super Admins | SCR-17 banner | amber banner |
| Unsaved changes | Page meta badge "Belum disimpan" and leave dialog | amber badge |

## 7. Glossary of UI Terms (Bahasa Indonesia)
Use these terms and no others. Codes and technical identifiers (DR-0102, DP-0007, STNK, KIR, SIM, APAR, P3K, PWA, ERP) stay as they are.

| English / internal | UI term | Note |
|---|---|---|
| Request (distribution request) | Request | loanword used in the CR scenarios; "permintaan" only in running prose |
| Request list | Daftar request | |
| Distribution queue | Antrian distribusi | |
| Distribution plan | Rencana distribusi | |
| Plan builder | Penyusun rencana | |
| Order (pool) | Order | the validated requests available for planning |
| Trip | Perjalanan | `TRIP-001` and `T1` codes stay |
| Shipment / job | Pengiriman | |
| Stop | Titik singgah | short form "Titik 2" in tight spaces |
| Route | Rute | |
| Cargo / load | Muatan | |
| Weight | Berat (kg) | weight only; no volume term |
| Cylinder | Tabung | |
| Capacity | Kapasitas | |
| Vehicle | Kendaraan | |
| Fleet | Armada | menu: "Jadwal armada" |
| Driver | Supir | role chip |
| Helper | Kernet | role chip |
| Crew | Kru | |
| Location | Lokasi | menu: "Lokasi" |
| Depot | Depot | |
| Region | Wilayah | |
| Department | Departemen | |
| Requester | Peminta | |
| Channel | Saluran | memo / email / WhatsApp / telepon / lainnya |
| Evidence / attachment | Bukti / Lampiran | |
| Priority | Prioritas | Rendah, Normal, Tinggi, Urgent |
| Why is this urgent? | Kenapa urgent? | |
| Needed by | Dibutuhkan paling lambat | short "Dibutuhkan" |
| Draft | Draft | |
| Submit | Kirim | "Kirim ke review", "Ajukan persetujuan" for plans |
| Validate | Validasi | verb button "Validasi" |
| Return for revision | Kembalikan untuk revisi | |
| Reject | Tolak | |
| Approve | Setujui | |
| Cancel (action) | Batalkan | |
| Save | Simpan | |
| Delete / remove | Hapus | |
| Deactivate / active / inactive | Nonaktifkan / Aktif / Nonaktif | |
| Filter / clear filters | Filter / Hapus semua filter | |
| Search | Cari | |
| Source (ERP / Manual) | Asal (ERP / Manual) | |
| Entered by | Dientry oleh | |
| Sync / Sync now | Sinkronisasi / Sync sekarang | |
| Schedule board | Jadwal armada | |
| Tentative | Sementara | |
| Blocked | Terblokir | |
| Clash | Bentrok | |
| Readiness / ready | Kesiapan / Siap | |
| Maintenance | Perawatan | |
| Downtime | Downtime | no translation (fleet term in use) |
| Leave | Cuti | |
| Retired | Pensiun | vehicle status |
| Expires / expired | Habis berlaku / Habis | "Habis dalam 18 hari", "Habis sejak 12-12-2026" |
| Annual tax | Pajak tahunan | |
| Insurance | Asuransi | |
| Check-in | Check-in | loanword in the CR scenarios |
| Pre-trip checklist | Checklist sebelum berangkat | |
| Loading check | Pemeriksaan muat | |
| Start / finish trip | Mulai perjalanan / Selesaikan perjalanan | |
| Arrived / departed | Tiba / Berangkat | |
| Result: done, partial, failed, deferred | Selesai, Sebagian, Gagal, Ditunda | |
| Photo / signature | Foto / Tanda tangan | |
| Unsent | Belum terkirim | |
| Conflict | Konflik | |
| Warning / error | Peringatan / Kesalahan | |
| Audit log | Log audit | |
| Four-eyes confirmation | Konfirmasi Super Admin lain | the user-facing phrase |
| Users and roles | Pengguna & peran | |
| Sign in / out | Masuk / Keluar | |
| Retry | Coba lagi | |
| Reload | Muat ulang | |

Formats: dates `dd-mm-yyyy` (as in the CR messages), 24-hour time, time zone shown as "WIB" where a plan time is entered, thousands separator "." and decimal "," (4.000 kg; 12,5 kg), weights in kg. Sentence case for buttons and headings; no ALL CAPS except small group labels in the sidebar.

## 8. Open UX Questions
| # | Question | Default applied here |
|---|---|---|
| UQ-1 | ~~WCAG baseline~~ **Closed**: target is WCAG 2.2 AA (coordinator decision) | 2.2 AA incl. 2.4.11, 2.5.7, 2.5.8, 3.3.7, 3.3.8 (§5.2) |
| UQ-2 | Shift list: free text today ("pagi"); the schedule board needs a defined list (S3 defines shift overlap) | Select with Pagi, Siang, Malam until SYSTEM-FLOW fixes it |
| UQ-3 | ~~Location menu for Manager~~ **Closed**: no menu entry (CR §3b). Still open (S7): may Manager and Admin see crew phone, KTP and SIM number? | Manager and Admin do not see KTP, phone or SIM number (security-engineer decides in S7) |
| UQ-4 | Expiry of a pending four-eyes role request | 7 days |
| UQ-5 | Photo and signature upload limits and attachment types (ADR-0006, API-SPEC) | Hint texts are placeholders until defined |
| UQ-6 | Loanword choices (Request, Check-in, Downtime) vs Indonesian words | As in the glossary; product owner may swap in one place |
| UQ-7 | Photo of failed checklist item: required or optional | Optional |
| UQ-8 | Keep the user's unsaved text after a 409 | Kept in a copy panel until reload |
| UQ-9 | Who decides on an ERP document cancelled after import | Supervisor and Manager (Admin sees the warning only) |
| UQ-10 | Original OQ-6: screens management found confusing | UX-REVIEW-0001 lists candidates; the product owner adds specifics |

## Appendix A: Screens carried over unchanged from v0.1 (not in Sprint 3)
### SCR-04: Trip Board (`/trips`) — kept for the operational phase; planning clashes are on SCR-14
```
+----------------------------------------------------------+
| Trips — Today 03/12/2026        [Day][Week] [Fleet v]    |
+----------------------------------------------------------+
| TRIP-001  Truk-01 B 1204 XYZ  Driver: Budi  Status: ▓▓▓░ In Transit |
|   ● Gudang (departed 08:02)                                |
|   ◐ Cust A — DR-0102a Delivered 09:40 ✓                   |
|   ○ Cust A — DR-0102b In progress                         |
|   ○ Supplier C — DR-0103 Pending                          |
|   ○ Gudang — return Pending                               |
| TRIP-002  Truk-02 ...        Status: ○ Planned            |
+----------------------------------------------------------+
```
- Trip status bar independent of per-stop job chips (FR-043). Click trip → detail: timeline, PODs, documents, cost capture. Labels follow §7 when built.

### SCR-05: Warehouse Preparation (`/warehouse`) — later phase (FR-030..033)
```
+----------------------------------------------------------+
| Shipments to prepare                                     |
+----------------------------------------------------------+
| SHP-0012  DR-0102a  60 tabung LPG  → SJ-0012 [Issue SJ]  |
|   Planned 60 | Picked [60] | Verified [60] | Diff [0]      |
|   [Confirm ready]                                        |
| SHP-0013  DR-0102b  40 tabung LPG  → SJ-0013 [Issue SJ]  |
|   Planned 40 | Picked [38] | ⚠ deviation → notify Distribution |
+----------------------------------------------------------+
```
- Actual qty entry triggers controlled-change workflow if ≠ plan. "Issue SJ" generates printable Surat Jalan (per shipment). Who operates it is decided with that module (CR OQ-12).

### SCR-07: Reconciliation (`/reconciliation`) — later phase; Admin and Manager
```
+----------------------------------------------------------+
| Reconciliation — DR-0102                    [Close eligible] |
+----------------------------------------------------------+
| Shipment | Planned | Actual out | Delivered | Variance | SJ | POD |
| SHP-0012 | 60      | 60          | 60        | 0       | ✓  | ✓  |
| SHP-0013 | 40      | 38          | 38        | -2 ⚠    | ✓  | ✓  |
|                                                          |
| Variance SHP-0013: 2 tabung short —                      |
|   [x] Returned to stock  [ ] Still at customer           |
|   [x] Escalated to Warehouse  [Resolve...]               |
|                                                          |
| Closure checklist: POD ✓ | SJ ✓ | Variances resolved ✓  |
| Stock impact: emitted to ERP pending ✓                   |
| [Close request] (enabled when all ✓)                     |
+----------------------------------------------------------+
```

### SCR-08: KPI Dashboard (`/reports`) — Manager and Super Admin
```
+----------------------------------------------------------+
| DMS Dashboard          Period: [Nov 2026 v] [Dept v]...  |
+----------------------------------------------------------+
| ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐      |
| │ OTD 92%  │ │ OTP 88%  │ │ Util 71% │ │ Consol.  │      |
| │ ▲ +3%    │ │ ▼ -2%    │ │          │ │ Rate 34% │      |
| └──────────┘ └──────────┘ └──────────┘ └──────────┘      |
| Charts: requests/day by type | trips by region |         |
|         failures by reason | cost per trip trend         |
| Exceptions queue: [3 overdue] [2 failed] [1 variance]    |
+----------------------------------------------------------+
```
The manual-intake control view (FR-003a: manual requests without evidence, share of urgent requests per enterer) is a section of `/reports/manual-intake` with the same card and table styles.

## Change Log
| Version | Date | Change | By |
|---|---|---|---|
| 0.2 | 2026-12-10 | CR-0001 / APR-0008: role-based navigation for the four web roles; SCR-01 rework (Admin entry, channel + evidence, location picker, urgent reason); URL filters for requests and plans; order-pool filters and per-cylinder cards with "pindahkan N" and keyboard path; location master; vehicle detail with expiry states; crew master; schedule board; ERP sync banner and origin badge; readiness warnings and loading check; driver/helper PWA screens SCR-20..26; users, roles and four-eyes confirmation; global error and warning patterns; Indonesian glossary; accessibility notes. Review of implemented screens in UX-REVIEW-0001 | ui-ux-designer |
| 0.2.1 | 2026-12-10 | v0.2 review fixes (frontend-engineer S4 review): WCAG target 2.2 AA (2.4.11, 3.3.7, 3.3.8 added); schedule clash colours (red only when both bookings committed, any draft overlap amber, flags from the server); loading check for every cargo class except general/fragile, Supervisor-only, read-only for Manager and Super Admin; SoD shown up front (disabled Validasi/Setujui with visible reason); Lokasi menu removed for Manager; four-eyes also for removal and deactivation; cylinder cards only for the expanded order with 50 units or fewer; undo until next action, board-scoped key; checkbox cards in role="group"; native dialog and headless combobox preference; PWA delivery split note | ui-ux-designer |
| 0.1.1 | 2026-12-04 | APR-0004: emergency reason, cargo class, time window on SCR-01; Validate action on SCR-02 (recorded as "0.2" in the v0.1 log; superseded by this version) | ui-ux-designer |
| 0.1 | 2026-12-03 | Initial wireframes & notes | ui-ux-designer |
