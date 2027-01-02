/**
 * The guide book: [Indonesian, English] pairs. `path` opens the menu, `match` are the first path parts whose help button
 * lands on the section. Explanations belong here, not on the screens. `points` are the steps or fields of the menu.
 */
export const GUIDE = [
  {
    id: 'alur', title: ['Alur kerja DMS', 'How work flows through DMS'], match: ['dashboard'],
    text: ['Satu pengiriman melewati delapan langkah. Setiap langkah punya menunya sendiri.', 'A delivery goes through eight steps. Each step has its own menu.'],
    ordered: true,
    points: [
      ['Permintaan masuk. SO dan PO dari ERP ditarik otomatis; permintaan lain dibuat di menu Permintaan baru.', 'A request comes in. Sales and purchase orders are pulled from the ERP; other requests are made under New request.'],
      ['Supervisor atau Manajer memeriksa berat, volume, dan luas, menetapkan prioritas, lalu menyetujui.', 'A Supervisor or Manager checks weight, volume and area, sets the priority and approves.'],
      ['Perencana memuat permintaan ke armada di Rencana distribusi, mengatur gudang, jam, dan rute, lalu mengajukan.', 'The planner loads requests onto vehicles under Distribution plans, sets warehouse, times and route, then submits.'],
      ['Manajer menyetujui rencana. Setiap perjalanan langsung mendapat surat perintah kerja (SPK).', 'The Manager approves the plan. Every trip gets a work order at once.'],
      ['Sopir dan kernet dipilih di SPK dari orang yang hadir hari itu. Perjalanan muncul di aplikasi lapangan sopir.', 'Driver and helpers are chosen on the work order from the people present that day. The trip appears in the driver’s field app.'],
      ['Barang dimuat dan kesiapan dilengkapi: kru absen, daftar periksa kendaraan, dan pemuatan. Setelah itu sopir dapat berangkat.', 'Goods are loaded and readiness is completed: crew check-in, vehicle checklist and loading. Then the driver can depart.'],
      ['Kru melaporkan tiba dan selesai di setiap titik beserta buktinya. Status pengiriman SO dikirim kembali ke ERP.', 'The crew reports arrival and completion at every stop with evidence. The delivery status of a sales order is sent back to the ERP.'],
      ['Kantor memeriksa jumlah yang sampai dan buktinya, lalu menutup permintaan. Sisa yang belum terkirim bisa dikirim ulang.', 'The office checks the quantities that arrived and the proof, then closes the request. What was not delivered can be sent again.'],
    ],
  },
  {
    id: 'umum', title: ['Yang sama di semua menu', 'The same in every menu'],
    points: [
      ['Tombol Kolom di atas tabel menentukan kolom yang tampil. Pilihan disimpan untuk akun Anda di perangkat ini. Kolom pertama selalu tampil.', 'The Columns button above a table chooses the columns shown. The choice is kept for your account on this device. The first column always stays.'],
      ['Saringan tetap terpasang saat Anda pindah menu dan kembali lagi.', 'Filters stay in place when you leave a menu and come back.'],
      ['Bahasa diganti di kanan atas. Menu yang tampil mengikuti izin akun Anda.', 'Change the language at the top right. The menus you see follow your permissions.'],
      ['Tombol tanda tanya di kanan atas membuka bagian panduan untuk menu yang sedang dibuka.', 'The question mark at the top right opens the guide at the menu you are in.'],
    ],
  },
  {
    id: 'dasbor', title: ['Dasbor', 'Dashboard'], path: '/dashboard',
    text: ['Ringkasan hari ini dan hal yang menunggu tindakan Anda.', 'Today at a glance and what waits for you.'],
    points: [
      ['Kotak angka di atas: jumlah permintaan menurut tahap dan yang terlambat. Ketuk untuk membuka daftarnya.', 'Numbers at the top: requests by stage and the late ones. Open one to see its list.'],
      ['30 hari terakhir: permintaan atau perjalanan per hari. Arahkan ke batang untuk melihat angkanya.', 'The last 30 days: requests or trips per day. Point at a bar to read its number.'],
      ['Perlu dikerjakan: semua yang menunggu Anda, dari yang paling mendesak. Ketuk barisnya untuk membuka daftarnya.', 'To do: everything that waits for you, the most urgent first. Open a line to see its list.'],
      ['Perjalanan hari ini sampai lusa: yang terlambat atau sedang di jalan tampil lebih dulu.', 'Trips today and the next two days: late trips and trips on the road come first.'],
      ['Ketersediaan armada: status kendaraan saat ini. Kinerja: 30 hari terakhir.', 'Fleet availability: vehicle status now. Performance: the last 30 days.'],
    ],
  },
  {
    id: 'permintaan-baru', title: ['Permintaan baru', 'New request'], path: '/requests/new',
    text: ['Untuk kebutuhan kirim yang tidak datang dari ERP.', 'For deliveries that do not come from the ERP.'],
    points: [
      ['Permintaan: jenis, departemen, dan nama orang yang meminta pengiriman, bukan data Anda sendiri.', 'Request: the type, department and name of the person who asks for the delivery, not your own.'],
      ['Titik antar: cukup lokasi tujuan. Gudang asal dan urutan rute diatur di rencana distribusi. Untuk penjemputan, isi titik jemputnya.', 'Delivery point: only the destination. The warehouse and the order of the route are set in the distribution plan. For a pickup, enter where to pick up.'],
      ['Lokasi yang belum ada dapat ditambahkan dari pemilih lokasi setelah draf pertama disimpan.', 'A missing location can be added from the location picker once the first draft is saved.'],
      ['Prioritas: mendesak wajib disertai alasan. Supervisor menetapkan prioritas akhir saat menyetujui.', 'Priority: urgent needs a reason. The Supervisor sets the final priority when approving.'],
      ['Muatan: draf boleh disimpan tanpa berat, volume, dan luas, tetapi ketiganya wajib lebih dari 0 sebelum disetujui karena dipakai untuk memilih kendaraan.', 'Cargo: a draft may lack weight, volume and area, but all three must be above 0 before approval because they decide the vehicle.'],
    ],
  },
  {
    id: 'semua-permintaan', title: ['Semua permintaan', 'All requests'], path: '/requests', match: ['requests'],
    text: ['Daftar semua permintaan, dari ERP dan yang dibuat manual.', 'Every request, from the ERP and made by hand.'],
    points: [
      ['Pemohon pada permintaan ERP adalah nama akun yang membuat pesanan di ERP.', 'The requester of an ERP request is the account that made the order in the ERP.'],
      ['Status: draf, menunggu tinjauan, siap direncanakan, masuk rencana, berjalan, rekonsiliasi, selesai. Permintaan juga bisa dikembalikan untuk revisi, ditolak, atau dibatalkan.', 'Status: draft, in review, ready to plan, planned, in progress, reconciliation, closed. A request can also be returned for revision, rejected or cancelled.'],
      ['Buka satu permintaan untuk menyetujui, melihat titik antar, barang, lampiran, pengambilan gudang di ERP, dan riwayatnya.', 'Open a request to approve it and to see its delivery points, goods, attachments, warehouse pickup in the ERP and history.'],
      ['Koreksi berat, volume, atau luas saat meninjau dicatat di riwayat.', 'Corrections of weight, volume or area during review are recorded in the history.'],
      ['Setelah barang diantar, permintaan pindah ke tab Perlu ditutup. Buka permintaannya, lihat bukti, periksa jumlah yang sampai, lalu tekan Tutup permintaan. Bila ada yang kurang, sisanya bisa dikirim ulang sebagai permintaan baru.', 'After the delivery a request moves to the To close tab. Open it, look at the proof, check the quantities that arrived, then press Close request. Missing goods can be sent again as a new request.'],
      ['Centang beberapa permintaan yang siap untuk direncanakan bersama.', 'Tick several ready requests to plan them together.'],
    ],
  },
  {
    id: 'riwayat', title: ['Riwayat permintaan', 'Request history'], path: '/requests/history',
    text: ['Catatan setiap langkah semua permintaan: kapan, oleh siapa, dan apa yang berubah. Tidak dapat diubah atau dihapus.', 'A record of every step of every request: when, by whom and what changed. It cannot be edited or deleted.'],
    points: [
      ['Cari dengan kode DR atau nomor SO, lalu saring menurut kegiatan dan tanggal.', 'Search by DR code or order number, then filter by activity and date.'],
      ['“Sistem (ERP)” berarti langkah itu dijalankan otomatis saat menarik data ERP.', '“System (ERP)” means the step ran by itself while pulling ERP data.'],
    ],
  },
  {
    id: 'rencana', title: ['Rencana distribusi', 'Distribution plans'], path: '/plans', match: ['plans'],
    text: ['Daftar rencana beserta statusnya. Tombol Rencana baru membuka penyusun rencana dalam dua langkah.', 'The plans and their status. The New plan button opens the plan builder, which has two steps.'],
    points: [
      ['Langkah 1, muat armada: pilih tanggal, lalu seret permintaan ke kendaraan atau tekan +. Muatan yang tidak cukup tetap menunggu untuk kendaraan lain.', 'Step 1, load the fleet: choose the day, then drag a request onto a vehicle or press +. What does not fit keeps waiting for another vehicle.'],
      ['Klik nomor polisi untuk membuka rincian armada: muatan, analitik rute, dan perkiraan biaya. Dari sana muatan dapat diturunkan dan rute terbaik dipakai.', 'Click a plate number for the details of that vehicle: load, route analytics and estimated cost. There you can unload goods and use the best route.'],
      ['Jarak diambil dari peta jalan untuk truk bila tersedia. Bila tidak, dihitung dari garis lurus dikali faktor jalan dengan kecepatan rata-rata. Kemacetan tidak dihitung.', 'Distance comes from the road map for trucks when available. Otherwise it is the straight line times a road factor at average speed. Traffic is not counted.'],
      ['Perkiraan biaya: uang tambahan sekali per wilayah tujuan untuk satu sopir dan satu kernet, ditambah BBM. Tarif diubah lewat tombol Atur tarif.', 'Estimated cost: the allowance once per destination region for one driver and one helper, plus fuel. Change the rates with the Edit rates button.'],
      ['Langkah 2, detail perjalanan: periksa gudang, jam, urutan titik, dan urutan muat. Jam terisi otomatis dari rute (WIB) dan dapat diubah.', 'Step 2, trip details: check warehouse, times, stop order and loading order. Times are filled in from the route (WIB) and can be changed.'],
      ['Stok ERP di layar ini hanya peringatan. Jumlah pastinya dicatat saat pemuatan.', 'ERP stock on this screen is only a warning. The final quantities are recorded when loading.'],
      ['Simpan draf menjalankan pengecekan kapasitas, muatan, jadwal, dan jumlah. Kesalahan wajib diperbaiki; peringatan cukup ditinjau.', 'Saving the draft checks capacity, cargo, schedule and quantities. Errors must be fixed; warnings only need a review.'],
      ['Setelah diajukan, Manajer menyetujui atau menolak. Rencana yang sudah aktif diubah lewat permintaan perubahan dengan persetujuan orang lain.', 'After submitting, the Manager approves or rejects. An active plan is changed through a change request approved by somebody else.'],
    ],
  },
  {
    id: 'spk', title: ['Surat perintah kerja', 'Work orders'], path: '/work-orders', match: ['work-orders'],
    text: ['SPK terbit otomatis untuk setiap perjalanan saat rencananya disetujui.', 'A work order is issued for every trip when its plan is approved.'],
    points: [
      ['Pilih satu sopir dan kernet bila perlu. Hanya orang yang hadir hari ini yang muncul.', 'Choose one driver and helpers if needed. Only people present today are listed.'],
      ['Orang yang cuti, sudah bertugas pada jam yang sama, atau SIM-nya bermasalah tetap terlihat beserta alasannya, tetapi tidak dapat dipilih.', 'People on leave, already working at that time or with a licence problem stay visible with the reason but cannot be chosen.'],
      ['Kru dapat diganti sampai perjalanan berangkat. Perjalanan berpindah ke aplikasi sopir yang baru.', 'The crew can be replaced until departure. The trip moves to the new driver’s app.'],
      ['Cetak SPK menghasilkan lembar berisi rute, barang, dan kolom tanda tangan.', 'Print work order gives a sheet with route, goods and space for signatures.'],
    ],
  },
  {
    id: 'kehadiran', title: ['Kehadiran kru', 'Crew attendance'], path: '/attendance', match: ['attendance'],
    text: ['Siapa yang bisa ditugaskan hari ini. Daftar mulai kosong setiap hari.', 'Who can be assigned today. The list starts empty every day.'],
    points: [
      ['Sopir atau kernet yang membuka aplikasi lapangan hari ini otomatis tercatat hadir.', 'A driver or helper who opens the field app today counts as present.'],
      ['Orang tanpa akun ditandai hadir oleh kantor. Catatan kantor mengalahkan aplikasi, jadi orang yang pulang dapat ditandai tidak hadir.', 'People without an account are marked by the office. The office record wins over the app, so somebody who went home can be marked as not present.'],
    ],
  },
  {
    id: 'jadwal', title: ['Perjalanan & jadwal', 'Trips & schedule'], path: '/schedule', match: ['schedule'],
    text: ['Kendaraan dan kru per hari beserta jam pakainya (WIB).', 'Vehicles and crew per day with their hours of use (WIB).'],
    points: [
      ['Kendaraan yang sudah kembali dapat dipakai lagi pada hari yang sama.', 'A vehicle that is back can be used again on the same day.'],
      ['Tanda “?” berarti jam kembali belum diisi, sehingga kendaraan dianggap terpakai sepanjang hari.', 'A “?” means the return time is missing, so the vehicle counts as used all day.'],
      ['Perjalanan lebih dari satu hari ditandai panah: “08.00 →” di hari berangkat dan “→ 21.50” di hari kembali.', 'A trip over more than one day has an arrow: “08.00 →” on the day it leaves and “→ 21.50” on the day it returns.'],
      ['Kru tanpa jadwal disembunyikan; tombol di bawah tabel menampilkannya.', 'Crew without a schedule are hidden; the button below the table shows them.'],
      ['Perawatan, kerusakan, dan cuti ikut ditampilkan.', 'Maintenance, breakdowns and leave are shown too.'],
    ],
  },
  {
    id: 'kesiapan', title: ['Kesiapan perjalanan', 'Trip readiness'], path: '/readiness', match: ['readiness'],
    text: ['Perjalanan yang menunggu berangkat beserta yang masih kurang, dan peringatan dokumen dari pengecekan harian.', 'Trips waiting to depart with what is still missing, and document warnings of the daily check.'],
    points: [
      ['Kehadiran kru pada perjalanan: sopir absen dari aplikasi lapangan. Supervisor dapat mencatatnya untuk kru tanpa HP.', 'Crew check-in on the trip: done by the driver in the field app. A Supervisor can record it for crew without a phone.'],
      ['Daftar periksa kendaraan: diisi sopir di aplikasi lapangan. Butir penting yang gagal menghalangi keberangkatan.', 'Vehicle checklist: filled in by the driver in the field app. A failed critical item stops the departure.'],
      ['Pemuatan barang: kantor mencatat stok gudang dan jumlah yang dimuat. Bila stok kurang, DMS dapat membuat permintaan pengambilan dari pemasok.', 'Goods loading: the office records warehouse stock and loaded quantities. When stock is short, DMS can make a pickup request from a supplier.'],
      ['Pengecekan muatan: wajib untuk muatan berbahaya, dilakukan Supervisor yang tidak menyusun rencananya.', 'Loading check: required for dangerous goods, done by a Supervisor who did not make the plan.'],
      ['Bila semua lengkap, tombol berangkat di aplikasi sopir menjadi aktif.', 'When everything is complete, the departure button in the driver’s app becomes active.'],
    ],
  },
  {
    id: 'lapangan', title: ['Aplikasi lapangan', 'Field app'],
    text: ['Dipakai sopir dan kernet di HP, juga saat sinyal hilang.', 'Used by drivers and helpers on their phone, also without a signal.'],
    points: [
      ['Akunnya dibuat di Pengguna & peran dan ditautkan ke orangnya di Karyawan. Tanpa tautan, perjalanan tidak muncul.', 'The account is made under Users & roles and linked to the person under Employees. Without the link no trips appear.'],
      ['Urutannya: absen, isi daftar periksa kendaraan, berangkat, laporkan tiba dan selesai di setiap titik dengan foto atau tanda tangan, lalu selesaikan perjalanan.', 'The order is: check in, fill in the vehicle checklist, depart, report arrival and completion at each stop with a photo or signature, then finish the trip.'],
      ['Laporan yang dibuat tanpa sinyal terkirim sendiri saat tersambung lagi.', 'Reports made without a signal are sent by themselves once the phone is connected again.'],
    ],
  },
  {
    id: 'kendaraan', title: ['Kendaraan', 'Vehicles'], path: '/fleet/vehicles', match: ['fleet'],
    text: ['Armada yang dapat dipilih perencana.', 'The vehicles planners can choose.'],
    points: [
      ['Identitas diisi sesuai STNK. Kapasitas berat, volume, luas, dan jenis muatan menentukan apa yang boleh dimuat.', 'Enter the identity as on the registration. Capacity in weight, volume and area and the cargo types decide what may be loaded.'],
      ['Isi konsumsi BBM (km per liter) agar biaya BBM di rencana dapat dihitung.', 'Enter the fuel consumption (km per litre) so the fuel cost of a plan can be worked out.'],
      ['Masa berlaku STNK, KIR, asuransi, dan kontrak sewa dipantau. Kendaraan dengan dokumen kedaluwarsa, perawatan, atau kerusakan tidak dapat dipakai.', 'Expiry of registration, inspection, insurance and rental contract is watched. A vehicle with an expired document, in maintenance or broken down cannot be used.'],
      ['Cek ketersediaan: rencana yang disetujui memblokir kendaraan, draf bersifat sementara.', 'Check availability: approved plans block a vehicle, drafts are tentative.'],
      ['Pindaian atau foto dokumen dapat diunggah di halaman kendaraan.', 'Scans or photos of documents can be uploaded on the vehicle page.'],
    ],
  },
  {
    id: 'pemantauan', title: ['Pemantauan perjalanan', 'Trip monitoring'], path: '/monitoring', match: ['monitoring'],
    text: ['Perjalanan hari ini, diperbarui otomatis setiap menit.', 'Today’s trips, refreshed every minute.'],
    points: [
      ['Perjalanan hari sebelumnya yang belum berangkat atau belum kembali tetap tampil di hari ini beserta tanggalnya.', 'Trips of earlier days that never departed or never came back stay in today’s list with their date.'],
      ['Lihat progres titik dan tugas, laporan terakhir dari kru, dan perjalanan yang perlu perhatian.', 'See the progress of stops and jobs, the last report of the crew and trips that need attention.'],
    ],
  },
  {
    id: 'laporan', title: ['Laporan & analitik', 'Reports & analytics'], path: '/reports', match: ['reports'],
    text: ['Kinerja distribusi dalam rentang tanggal yang Anda pilih.', 'Distribution performance for the dates you choose.'],
    points: [
      ['Permintaan dan perjalanan per hari, permintaan menurut tipe, serta pemakaian armada. Setiap grafik dapat dilihat sebagai tabel.', 'Requests and trips per day, requests by type and use of the fleet. Every chart can be viewed as a table.'],
    ],
  },
  {
    id: 'pelanggan', title: ['Pelanggan', 'Customers'], path: '/customers', match: ['customers'],
    text: ['Data pelanggan, sebagian besar disalin dari ERP.', 'Customer data, mostly copied from the ERP.'],
    points: [['Alamat kirim pelanggan tersimpan sebagai lokasi dan dapat dipilih sebagai titik antar.', 'Delivery addresses are kept as locations and can be chosen as a delivery point.']],
  },
  {
    id: 'karyawan', title: ['Karyawan', 'Employees'], path: '/employees', match: ['employees'],
    text: ['Satu daftar orang, termasuk sopir dan kernet.', 'One list of people, drivers and helpers included.'],
    points: [
      ['Karyawan dari ERP diperbarui otomatis. Data SIM, cuti, dan akun aplikasi lapangan diisi di DMS.', 'Employees from the ERP are updated automatically. Licence, leave and the field app account are entered in DMS.'],
      ['Sopir baru dapat dipilih setelah nomor SIM-nya diisi.', 'A driver can be chosen only after the licence number is entered.'],
      ['Data pribadi disamarkan. Setiap kali ditampilkan, hal itu dicatat.', 'Personal data is masked. Every time it is shown, that is recorded.'],
    ],
  },
  {
    id: 'lokasi', title: ['Lokasi', 'Locations'], path: '/locations', match: ['locations'],
    text: ['Gudang, pelanggan, pemasok, dan lokasi proyek yang dipakai di permintaan dan rencana.', 'Warehouses, customers, suppliers and project sites used in requests and plans.'],
    points: [
      ['Isi koordinat agar jarak, jam, dan rute terbaik dapat dihitung. Isi wilayah agar uang tambahan kru dapat dihitung.', 'Enter coordinates so distance, times and the best route can be worked out. Enter the region so the crew allowance can be worked out.'],
      ['Kode lokasi harus unik dan tidak dapat diubah setelah disimpan.', 'A location code must be unique and cannot be changed after saving.'],
    ],
  },
  {
    id: 'pengguna', title: ['Pengguna & peran', 'Users & roles'], path: '/admin/users', match: ['admin'],
    text: ['Akun, peran, dan izin. Perubahan langsung berlaku dan tercatat.', 'Accounts, roles and permissions. Changes apply at once and are recorded.'],
    points: [
      ['Peran memberi izin bawaan. Izin dapat ditambah atau dikurangi per orang, misalnya Admin yang bertugas sebagai perencana.', 'A role gives default permissions. They can be added or removed per person, for example an Admin who works as a planner.'],
      ['Perubahan peran, kata sandi, dan status akun Manajer atau Super Admin berlaku setelah orang kedua mengonfirmasi.', 'Changes to the role, password or status of a Manager or Super Admin apply after a second person confirms.'],
      ['Pengguna baru wajib mengganti kata sandi saat masuk pertama kali.', 'A new user must change the password at first sign-in.'],
    ],
  },
  {
    id: 'erp', title: ['Integrasi ERP', 'ERP integration'], path: '/integrations/erp', match: ['integrations'],
    text: ['Penghubung antara DMS dan ERP.', 'The link between DMS and the ERP.'],
    points: [
      ['Pesanan ditarik otomatis secara terjadwal. Hanya pesanan yang dikirim sendiri oleh perusahaan yang masuk.', 'Orders are pulled on a schedule. Only orders the company delivers itself come in.'],
      ['Data induk (gudang, lokasi, pelanggan, karyawan, nama pemohon) ditarik setiap malam. Isian yang sudah ada di DMS tidak ditimpa.', 'Master data (warehouses, sites, customers, employees, requester names) is pulled every night. What is already filled in in DMS is not overwritten.'],
      ['Dokumen yang gagal berulang kali masuk karantina. Perbaiki datanya di ERP dulu, lalu coba ulang.', 'Documents that keep failing go into quarantine. Correct the data in the ERP first, then retry.'],
      ['DMS hanya mengirim status pengiriman ke ERP. Stok dan status SO di ERP tidak diubah.', 'DMS sends only delivery statuses to the ERP. Stock and the order status in the ERP are not changed.'],
    ],
  },
]

/** Section for a page address, so the help button opens the right place. */
export function guideFor(pathname) {
  const exact = GUIDE.find((s) => s.path === pathname)
  return (exact || GUIDE.find((s) => s.match?.includes(pathname.split('/')[1])) || GUIDE[0]).id
}
