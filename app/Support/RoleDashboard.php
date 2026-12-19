<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\ApprovalLog;
use App\Models\ArchiveRecord;
use App\Models\AssetLoan;
use App\Models\BmdAsset;
use App\Models\BmdTransaction;
use App\Models\CashRequest;
use App\Models\Event;
use App\Models\EventTask;
use App\Models\IncomingLetter;
use App\Models\LetterDisposition;
use App\Models\OfficialTravelRequest;
use App\Models\OutgoingLetter;
use App\Models\RoomBooking;
use App\Models\SecurityThreat;
use App\Models\StockRequest;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\VehicleAssignment;
use App\Models\VehicleExpense;
use App\Models\VehicleRequest;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Data dashboard untuk semua role, seluruhnya dari isi database.
 * Tampilannya satu (dashboard.main), yang berbeda hanya isinya.
 */
class RoleDashboard
{
    /**
     * Urutan ini menentukan dashboard yang dipakai bila satu akun punya beberapa role.
     * Tiap kode role punya animasi banner di public/images/dashboard: {kode}.webp dan {kode}-diam.webp.
     */
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'kepala_bagian' => 'Kepala Bagian',
        'kasubbag' => 'Kasubbag',
        'pengemudi' => 'Pengemudi',
        'auditor' => 'Auditor',
        'admin_inventaris' => 'Admin Inventaris',
        'petugas_arsip' => 'Petugas Arsip',
        'pengurus_bmd' => 'Pengurus BMD',
        'admin_kendaraan' => 'Admin Kendaraan',
        'bendahara' => 'Bendahara',
        'admin_fasilitas' => 'Admin Fasilitas',
        'admin_protokol' => 'Admin Protokol',
        'admin_perjalanan_dinas' => 'Admin Perjalanan Dinas',
        'admin_persuratan' => 'Admin Persuratan',
        'pegawai' => 'Pegawai',
    ];

    /** Isi svg, dipakai kartu data, grafik, notifikasi, dan akses cepat. */
    public const ICONS = [
        'file' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'mail' => '<path d="M3 8l9 6 9-6M5 19h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2z"/>',
        'send' => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'pulse' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'check' => '<path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'cross' => '<circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 8-8M16 7l3 3"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="M8 17v-4M13 17V8M18 17v-7"/>',
        'archive' => '<rect x="2" y="3" width="20" height="5" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8M10 12h4"/>',
        'box' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5z"/><path d="M3 8l9 5 9-5M12 13v8"/>',
        'bank' => '<path d="M3 21h18M4 18h16M6 18v-7M10 18v-7M14 18v-7M18 18v-7M12 3 3 8h18z"/>',
        'car' => '<path d="M3 13l2-5a2 2 0 0 1 1.9-1.4h10.2A2 2 0 0 1 19 8l2 5v4H3z"/><circle cx="7.5" cy="17" r="1.5"/><circle cx="16.5" cy="17" r="1.5"/>',
        'fuel' => '<path d="M4 21V5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v16M3 21h12M4 10h10"/><path d="M14 8h2a2 2 0 0 1 2 2v6a1.5 1.5 0 0 0 3 0V9l-3-3"/>',
        'money' => '<rect x="2" y="6" width="20" height="13" rx="2.5"/><circle cx="12" cy="12.5" r="2.6"/>',
        'room' => '<path d="M3 21h18M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16M9 8h1M14 8h1M9 12h1M14 12h1"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2.5"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'travel' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 13h18"/>',
        'help' => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .8-1 1.7M12 17h.01"/>',
    ];

    /** Akses cepat: nama route => [nama, keterangan, ikon]. */
    private const MENUS = [
        'super-admin.users.index' => ['Kelola User', 'Akun & role', 'users'],
        'pejabat.approvals.index' => ['Persetujuan', 'Inbox pejabat', 'check'],
        'super-admin.security.index' => ['Keamanan Siber', 'Ancaman & IP', 'shield'],
        'super-admin.activity-log.index' => ['Audit Log', 'Jejak aktivitas', 'clock'],
        'super-admin.roles.index' => ['Kelola Role', 'Hak akses', 'key'],
        'pejabat.dispositions.index' => ['Disposisi Surat', 'Surat masuk', 'mail'],
        'pejabat.reviews.index' => ['Review Hasil', 'Hasil disposisi', 'check'],
        'pejabat.outgoing-letters.index' => ['Setujui Surat', 'Surat keluar', 'send'],
        'dispositions.index' => ['Disposisi Saya', 'Tugas dari surat', 'mail'],
        'disposition-tracking' => ['Pantau Disposisi', 'Posisi surat', 'pulse'],
        'event-tasks.index' => ['Tugas Kegiatan', 'Dari protokol', 'calendar'],
        'reports.index' => ['Laporan', 'Rekap semua modul', 'chart'],
        'auditor.reports.index' => ['Laporan Pemeriksaan', 'Semua modul', 'chart'],
        'auditor.reports.correspondence' => ['Persuratan', 'Laporan', 'mail'],
        'auditor.reports.loans' => ['Peminjaman', 'Laporan', 'box'],
        'auditor.reports.stock' => ['Stok ATK', 'Laporan', 'archive'],
        'auditor.reports.vehicles' => ['Kendaraan', 'Laporan', 'car'],
        'auditor.reports.bookings' => ['Ruangan', 'Laporan', 'room'],
        'auditor.reports.travel' => ['Perjalanan Dinas', 'Laporan', 'travel'],
        'pengemudi.tasks.index' => ['Tugas Saya', 'Perjalanan', 'car'],
        'pengemudi.expenses.index' => ['BBM & Biaya', 'Catat struk', 'fuel'],
        'admin.persuratan.incoming-letters.index' => ['Surat Masuk', 'Persuratan', 'mail'],
        'admin.persuratan.outgoing-letters.index' => ['Surat Keluar', 'Persuratan', 'send'],
        'admin.arsip.ready-letters.index' => ['Surat Siap', 'Belum diarsipkan', 'mail'],
        'admin.arsip.records.index' => ['Arsip', 'Daftar arsip', 'archive'],
        'admin.arsip.classifications.index' => ['Klasifikasi', 'Kode & retensi', 'file'],
        'admin.inventaris.assets.index' => ['Inventaris', 'Aset kantor', 'box'],
        'admin.inventaris.loans.index' => ['Peminjaman', 'Serah & kembali', 'clock'],
        'admin.inventaris.supply-items.index' => ['Item ATK', 'Kartu stok', 'archive'],
        'admin.inventaris.stock-requests.index' => ['Permintaan ATK', 'Keluarkan barang', 'file'],
        'admin.barang-daerah.assets.index' => ['BMD', 'Barang daerah', 'bank'],
        'admin.barang-daerah.room-cards.index' => ['Kartu Ruangan', 'KIR', 'room'],
        'admin.barang-daerah.reports.index' => ['Laporan BMD', 'Rekap barang', 'chart'],
        'admin.kendaraan.requests.index' => ['Permohonan', 'Tugaskan mobil', 'file'],
        'admin.kendaraan.vehicles.index' => ['Kendaraan', 'Armada dinas', 'car'],
        'admin.kendaraan.drivers.index' => ['Pengemudi', 'SIM & tugas', 'users'],
        'admin.kendaraan.expenses.index' => ['BBM & Biaya', 'Periksa bukti', 'fuel'],
        'admin.keuangan.cash-requests.index' => ['Keuangan', 'Pembayaran uang', 'money'],
        'admin.keuangan.vehicle-payments.index' => ['Bayar Kendaraan', 'BBM & servis', 'car'],
        'admin.fasilitas.bookings.index' => ['Booking', 'Siapkan & periksa', 'calendar'],
        'admin.fasilitas.rooms.index' => ['Ruangan', 'Daftar ruangan', 'room'],
        'admin.fasilitas.schedule.index' => ['Jadwal Ruangan', 'Per hari', 'clock'],
        'admin.protokol.events.index' => ['Kegiatan', 'Protokol', 'calendar'],
        'admin.protokol.events.create' => ['Kegiatan Baru', 'Ajukan acara', 'file'],
        'admin.perjalanan-dinas.requests.index' => ['Perjalanan Dinas', 'Permohonan', 'travel'],
        'pegawai.asset-loans.index' => ['Pinjam Aset', 'Pengajuan saya', 'box'],
        'pegawai.stock-requests.index' => ['Minta ATK', 'Pengajuan saya', 'archive'],
        'pegawai.room-bookings.index' => ['Booking Ruangan', 'Pengajuan saya', 'room'],
        'pegawai.vehicle-requests.index' => ['Pinjam Kendaraan', 'Pengajuan saya', 'car'],
        'pegawai.travel-requests.index' => ['Dinas Luar', 'Pengajuan saya', 'travel'],
        'pegawai.cash-requests.index' => ['Pengajuan Uang', 'Pengajuan saya', 'money'],
    ];

    /** Menu khusus tiap role. Menu pengajuan dan disposisi ditambahkan menurut hak aksesnya. */
    private const ROLE_MENUS = [
        'super_admin' => [
            'super-admin.users.index', 'pejabat.approvals.index', 'super-admin.security.index', 'super-admin.activity-log.index', 'super-admin.roles.index', 'reports.index',
            'admin.persuratan.incoming-letters.index', 'admin.persuratan.outgoing-letters.index', 'admin.arsip.records.index', 'admin.inventaris.assets.index', 'admin.barang-daerah.assets.index',
            'admin.kendaraan.requests.index', 'admin.keuangan.cash-requests.index', 'admin.fasilitas.bookings.index', 'admin.protokol.events.index', 'admin.perjalanan-dinas.requests.index',
        ],
        'kepala_bagian' => ['pejabat.approvals.index', 'pejabat.dispositions.index', 'pejabat.reviews.index', 'pejabat.outgoing-letters.index', 'disposition-tracking', 'reports.index'],
        'kasubbag' => ['pejabat.approvals.index', 'pejabat.reviews.index', 'reports.index'],
        'pengemudi' => ['pengemudi.tasks.index', 'pengemudi.expenses.index'],
        'auditor' => ['auditor.reports.index', 'auditor.reports.correspondence', 'auditor.reports.loans', 'auditor.reports.stock', 'auditor.reports.vehicles', 'auditor.reports.bookings', 'auditor.reports.travel'],
        'admin_inventaris' => ['admin.inventaris.loans.index', 'admin.inventaris.stock-requests.index', 'admin.inventaris.assets.index', 'admin.inventaris.supply-items.index'],
        'petugas_arsip' => ['admin.arsip.ready-letters.index', 'admin.arsip.records.index', 'admin.arsip.classifications.index'],
        'pengurus_bmd' => ['admin.barang-daerah.assets.index', 'admin.barang-daerah.room-cards.index', 'admin.barang-daerah.reports.index'],
        'admin_kendaraan' => ['admin.kendaraan.requests.index', 'admin.kendaraan.vehicles.index', 'admin.kendaraan.drivers.index', 'admin.kendaraan.expenses.index'],
        'bendahara' => ['admin.keuangan.cash-requests.index', 'admin.keuangan.vehicle-payments.index'],
        'admin_fasilitas' => ['admin.fasilitas.bookings.index', 'admin.fasilitas.schedule.index', 'admin.fasilitas.rooms.index'],
        'admin_protokol' => ['admin.protokol.events.index', 'admin.protokol.events.create'],
        'admin_perjalanan_dinas' => ['admin.perjalanan-dinas.requests.index'],
        'admin_persuratan' => ['admin.persuratan.incoming-letters.index', 'admin.persuratan.outgoing-letters.index', 'disposition-tracking'],
        'pegawai' => [],
    ];

    /** Pekerjaan yang menunggu: nama route => [jenis ikon, judul, keterangan]. Angkanya dari TaskCounts. */
    private const TASKS = [
        'pejabat.approvals.index' => ['approve', 'Pengajuan menunggu keputusan', 'pengajuan bisa Anda putuskan'],
        'pejabat.dispositions.index' => ['mail', 'Surat menunggu disposisi', 'surat belum Anda disposisikan'],
        'pejabat.reviews.index' => ['mail', 'Hasil menunggu review', 'hasil disposisi perlu diperiksa'],
        'pejabat.outgoing-letters.index' => ['mail', 'Surat keluar menunggu persetujuan', 'surat perlu disetujui'],
        'pengemudi.tasks.index' => ['car', 'Tugas perjalanan', 'perjalanan belum selesai'],
        'dispositions.index' => ['mail', 'Disposisi untuk Anda', 'disposisi perlu dikerjakan'],
        'event-tasks.index' => ['calendar', 'Tugas kegiatan', 'tugas kegiatan belum selesai'],
        'admin.arsip.ready-letters.index' => ['mail', 'Surat siap diarsipkan', 'surat belum didaftarkan sebagai arsip'],
        'admin.arsip.records.index' => ['security', 'Arsip habis masa aktif', 'arsip perlu ditentukan nasibnya'],
        'admin.inventaris.loans.index' => ['box', 'Peminjaman aset', 'pinjaman perlu diserahkan atau ditagih'],
        'admin.inventaris.stock-requests.index' => ['box', 'Permintaan ATK', 'permintaan siap dikeluarkan'],
        'admin.inventaris.supply-items.index' => ['security', 'Stok ATK menipis', 'barang hampir atau sudah habis'],
        'admin.barang-daerah.assets.index' => ['box', 'BMD belum digolongkan', 'barang belum punya golongan'],
        'admin.kendaraan.requests.index' => ['car', 'Permohonan kendaraan', 'permohonan perlu ditugaskan'],
        'admin.kendaraan.expenses.index' => ['money', 'Biaya kendaraan', 'bukti perlu diverifikasi'],
        'admin.kendaraan.vehicles.index' => ['security', 'Kendaraan perlu perhatian', 'kendaraan mendekati pajak, STNK, atau servis'],
        'admin.keuangan.cash-requests.index' => ['money', 'Pengajuan uang', 'pengajuan perlu dibayar atau diperiksa LPJ-nya'],
        'admin.keuangan.vehicle-payments.index' => ['car', 'Biaya kendaraan', 'biaya perlu dibayar'],
        'admin.fasilitas.bookings.index' => ['calendar', 'Booking ruangan', 'booking perlu disiapkan atau diperiksa'],
        'admin.protokol.events.index' => ['calendar', 'Laporan kegiatan', 'kegiatan selesai belum ada laporannya'],
        'admin.perjalanan-dinas.requests.index' => ['travel', 'Perjalanan dinas', 'permohonan perlu diperiksa'],
        'super-admin.security.index' => ['security', 'Kejadian keamanan', 'kejadian belum ditangani'],
        'super-admin.users.index' => ['user', 'Akun tanpa akses', 'akun belum punya role aktif'],
        'pegawai.cash-requests.index' => ['money', 'LPJ uang panjar', 'panjar belum dipertanggungjawabkan'],
        'pegawai.travel-requests.index' => ['travel', 'Perjalanan dinas Anda', 'perjalanan perlu diperbaiki atau dibuat LPJ-nya'],
    ];

    /** Sudah tampil satu per satu lewat DispositionSummary, jadi tidak diulang sebagai jumlah. */
    private const DISPOSITION_ROUTES = ['dispositions.index', 'pejabat.dispositions.index', 'pejabat.reviews.index'];

    /** Super admin membawahi semua modul, jadi pekerjaan rutin tiap modul tidak ikut masuk notifikasinya. */
    private const SUPER_ADMIN_ALERTS = ['super-admin.security.index', 'super-admin.users.index'];

    /** Batas per jenis supaya dashboard tetap ringan. Bila lebih, ditambah satu baris "Lihat semua". */
    private const MAX_PER_TASK = 100;

    private const APPROVAL_LABELS = [
        'asset-loan' => 'Peminjaman aset', 'vehicle-request' => 'Kendaraan dinas', 'room-booking' => 'Booking ruangan', 'stock-request' => 'Permintaan ATK',
        'travel-request' => 'Perjalanan dinas', 'vehicle-expense' => 'Biaya kendaraan', 'cash-request' => 'Pengajuan uang', 'event' => 'Kegiatan',
    ];

    private const REQUEST_GROUPS = ['Menunggu' => ['#3b82f6', 'clock'], 'Disetujui' => ['#10b981', 'check'], 'Ditolak' => ['#ef4444', 'cross']];

    private const DAYS = 30;

    private const COLORS = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#0ea5e9', '#f97316', '#14b8a6'];

    private function __construct(private User $user, private string $role) {}

    /** @return array<string, mixed> */
    public static function for(User $user, string $role): array
    {
        return (new self($user, $role))->data();
    }

    /** @return array<string, mixed> */
    private function data(): array
    {
        $counts = collect(TaskCounts::for($this->user));
        $content = match ($this->role) {
            'super_admin' => $this->superAdmin(),
            'kepala_bagian', 'kasubbag' => $this->official($counts),
            'pengemudi' => $this->driver($counts),
            'auditor' => $this->auditor(),
            'admin_inventaris' => $this->inventory($counts),
            'petugas_arsip' => $this->archive($counts),
            'pengurus_bmd' => $this->regionalAssets($counts),
            'admin_kendaraan' => $this->vehicles($counts),
            'bendahara' => $this->treasurer(),
            'admin_fasilitas' => $this->facilities($counts),
            'admin_protokol' => $this->protocol($counts),
            'admin_perjalanan_dinas' => $this->travel($counts),
            'admin_persuratan' => $this->correspondence(),
            default => $this->employee($counts),
        };

        return $content + [
            'role' => self::ROLES[$this->role],
            'art' => $this->role,
            'banner' => $this->banner($counts),
            'menus' => $this->menus(),
            'schedule' => $this->schedule(),
            'notifications' => $this->notifications($counts),
            'contacts' => $this->contacts(),
            'people' => $this->people(),
        ];
    }

    // ---------------------------------------------------------------- isi tiap role

    /** @return array{kpis: list<array<string, mixed>>, series: array<string, array<string, mixed>>, table: array<string, mixed>} */
    private function superAdmin(): array
    {
        $logins = ActivityLog::where('action', 'auth.login');
        $unresolved = SecurityThreat::unresolved()->count();

        return [
            'kpis' => [
                $this->requestMetric('Total Pengajuan', 'pengajuan bulan ini', 'pejabat.approvals.index', RequestApproval::TYPES),
                $this->metric('Surat Masuk', 'surat dicatat bulan ini', '#d946ef', 'mail', 'admin.persuratan.incoming-letters.index', IncomingLetter::query()),
                $this->kpi('Pengguna Aktif', 'pernah masuk bulan ini', '#10b981', 'users', 'super-admin.users.index', $this->spark($this->perDay($logins->clone())),
                    $this->compare(fn ($range) => $logins->clone()->whereBetween('created_at', $range)->distinct()->count('actor_user_id')), ' / '.User::whereNull('deactivated_at')->count()),
                $this->metric('Kejadian Keamanan', $unresolved ? $unresolved.' belum ditangani' : 'semua sudah ditangani', '#ef4444', 'shield', 'super-admin.security.index', SecurityThreat::query(), 'first_seen_at', lowerIsBetter: true),
            ],
            'series' => [
                'pengajuan' => $this->requestSeries(RequestApproval::TYPES),
                'surat' => $this->series('Surat Masuk', 'Surat dicatat', 'Selesai', 'mail', IncomingLetter::query(), 'created_at', IncomingLetter::query(), 'completed_at'),
                'aktivitas' => $this->series('Aktivitas Sistem', 'Aktivitas tercatat', 'Login', 'pulse', ActivityLog::query(), 'created_at', $logins, 'created_at'),
            ],
            'table' => $this->requestTable(array_keys(RequestApproval::TYPES)),
        ];
    }

    private function official(Collection $counts): array
    {
        $types = array_filter(RequestApproval::TYPES, fn (string $type) => RequestApproval::canDecide($type, $this->user), ARRAY_FILTER_USE_KEY);
        $decisions = ApprovalLog::where('approver_user_id', $this->user->id);
        $dispositions = LetterDisposition::where(fn ($q) => $q->where('to_user_id', $this->user->id)->orWhere('from_user_id', $this->user->id));
        $isHead = $this->role === 'kepala_bagian';
        $letters = $isHead
            ? IncomingLetter::whereNotNull('forwarded_at')->where(fn ($q) => $q->where('directed_to_user_id', $this->user->id)->orWhereNull('directed_to_user_id'))
            : LetterDisposition::forUser($this->user->id);

        return [
            'kpis' => [
                $this->requestMetric('Pengajuan Masuk', $counts['pejabat.approvals.index'].' menunggu keputusan', 'pejabat.approvals.index', $types),
                $isHead
                    ? $this->metric('Surat untuk Anda', $counts['pejabat.dispositions.index'].' menunggu disposisi', '#d946ef', 'mail', 'pejabat.dispositions.index', $letters, 'forwarded_at')
                    : $this->metric('Disposisi Masuk', $counts['dispositions.index'].' perlu dikerjakan', '#d946ef', 'mail', 'dispositions.index', $letters),
                $this->metric('Keputusan Anda', 'pengajuan diputuskan bulan ini', '#10b981', 'check', 'pejabat.approvals.index', $decisions),
                $this->metric('Hasil Diperiksa', $counts['pejabat.reviews.index'].' menunggu review', '#f59e0b', 'file', 'pejabat.reviews.index', LetterDisposition::where('reviewed_by', $this->user->id), 'reviewed_at'),
            ],
            'series' => [
                'pengajuan' => $this->requestSeries($types),
                'disposisi' => $this->series('Disposisi', 'Disposisi dibuat', 'Diperiksa', 'mail', $dispositions, 'created_at', $dispositions, 'reviewed_at'),
                'keputusan' => $this->series('Keputusan Anda', 'Diputuskan', 'Disetujui', 'check', $decisions, 'created_at', $decisions->clone()->where('decision', 'approved'), 'created_at'),
            ],
            'table' => $this->requestTable(array_keys($types)),
        ];
    }

    private function employee(Collection $counts): array
    {
        $own = fn (Builder $query) => $query->where($query->getModel() instanceof Event ? 'coordinator_user_id' : ($query->getModel() instanceof VehicleExpense ? 'recorded_by_user_id' : 'requester_user_id'), $this->user->id);
        $types = array_diff_key(RequestApproval::TYPES, array_flip(['vehicle-expense', 'event']));
        $dispositions = LetterDisposition::forUser($this->user->id);
        $tasks = EventTask::releasedTo($this->user);

        return [
            'kpis' => [
                $this->requestMetric('Pengajuan Saya', 'diajukan bulan ini', 'pegawai.room-bookings.index', $types, $own),
                $this->metric('Disposisi Masuk', $counts['dispositions.index'].' perlu dikerjakan', '#d946ef', 'mail', 'dispositions.index', $dispositions),
                $this->metric('Tugas Kegiatan', $counts['event-tasks.index'].' belum selesai', '#f59e0b', 'calendar', 'event-tasks.index', $tasks),
                $this->metric('Perjalanan Dinas', 'berangkat bulan ini', '#10b981', 'travel', 'pegawai.travel-requests.index', OfficialTravelRequest::involving($this->user)->whereIn('status', ['approved', 'reported', 'completed']), 'departure_at'),
            ],
            'series' => [
                'pengajuan' => $this->requestSeries($types, $own),
                'disposisi' => $this->series('Disposisi', 'Disposisi masuk', 'Dikirim', 'mail', $dispositions, 'created_at', $dispositions, 'submitted_at'),
                'kegiatan' => $this->series('Tugas Kegiatan', 'Tugas masuk', 'Selesai', 'calendar', $tasks, 'created_at', $tasks, 'completed_at'),
            ],
            'table' => $this->requestTable(array_keys($types), $own, 'Pengajuan Saya'),
        ];
    }

    private function driver(Collection $counts): array
    {
        $tasks = VehicleAssignment::where('driver_user_id', $this->user->id)->released()->where('status', '!=', 'declined');
        $expenses = VehicleExpense::where('recorded_by_user_id', $this->user->id);
        $dispositions = LetterDisposition::forUser($this->user->id);
        $rows = $tasks->clone()->with(['request.requester', 'vehicle'])
            ->where(fn ($q) => $q->where('status', '!=', 'returned')->orWhere('planned_start_at', '>=', $this->since()))->get()
            ->map(fn (VehicleAssignment $task) => $this->row($task, $task->request->request_number, $task->vehicle?->license_plate ?? '-', $task->planned_start_at,
                match ($task->status) {
                    'returned' => 'Selesai',
                    'departed' => 'Berjalan',
                    default => 'Belum Berangkat',
                }, $task->statusLabel(), $task->request->requester?->name, $task->request->purpose.' ke '.$task->request->destination, route('pengemudi.tasks.show', $task)));

        return [
            'kpis' => [
                $this->metric('Perjalanan', $counts['pengemudi.tasks.index'].' belum selesai', '#2563eb', 'car', 'pengemudi.tasks.index', $tasks, 'planned_start_at'),
                $this->metric('Jarak Tempuh', 'km bulan ini', '#10b981', 'pulse', 'pengemudi.tasks.index', $tasks->clone()->whereNotNull('odometer_end'), 'actual_end_at', 'odometer_end - odometer_start', unit: ' km'),
                $this->metric('BBM Terpakai', 'liter bulan ini', '#f59e0b', 'fuel', 'pengemudi.expenses.index', $expenses->clone()->where('type', 'fuel')->where('status', '!=', 'rejected'), 'spent_on', 'liters', unit: ' L'),
                $this->metric('Biaya Dicatat', $expenses->clone()->where('status', 'submitted')->count().' menunggu verifikasi', '#d946ef', 'money', 'pengemudi.expenses.index', $expenses->clone()->where('status', '!=', 'rejected'), 'spent_on', 'cost', rupiah: true),
            ],
            'series' => [
                'perjalanan' => $this->series('Perjalanan', 'Perjalanan', 'Selesai', 'car', $tasks, 'planned_start_at', $tasks, 'actual_end_at'),
                'biaya' => $this->series('BBM & Biaya', 'Biaya dicatat', 'Diverifikasi', 'fuel', $expenses, 'spent_on', $expenses, 'verified_at'),
                'disposisi' => $this->series('Disposisi', 'Disposisi masuk', 'Dikirim', 'mail', $dispositions, 'created_at', $dispositions, 'submitted_at'),
            ],
            'table' => $this->table('Tugas Perjalanan', 'Yang belum selesai dan 30 hari terakhir', 'No. Permohonan', 'Kendaraan', 'Pemohon', $rows,
                ['Belum Berangkat' => ['#3b82f6', 'clock'], 'Berjalan' => ['#f59e0b', 'car'], 'Selesai' => ['#10b981', 'check']]),
        ];
    }

    private function auditor(): array
    {
        $types = ['asset-loan', 'stock-request', 'vehicle-request', 'room-booking', 'travel-request'];
        $classes = array_intersect_key(RequestApproval::TYPES, array_flip($types));
        $travels = OfficialTravelRequest::whereIn('status', ['approved', 'reported', 'completed']);

        return [
            'kpis' => [
                $this->requestMetric('Total Pengajuan', 'lima modul, bulan ini', 'auditor.reports.index', $classes),
                $this->metric('Surat Masuk', 'surat dicatat bulan ini', '#d946ef', 'mail', 'auditor.reports.correspondence', IncomingLetter::query()),
                $this->metric('Transaksi Stok', 'mutasi ATK bulan ini', '#f59e0b', 'box', 'auditor.reports.stock', StockTransaction::query()),
                $this->metric('Perjalanan Dinas', 'berangkat bulan ini', '#10b981', 'travel', 'auditor.reports.travel', $travels, 'departure_at'),
            ],
            'series' => [
                'pengajuan' => $this->requestSeries($classes),
                'surat' => $this->series('Surat Masuk', 'Surat dicatat', 'Selesai', 'mail', IncomingLetter::query(), 'created_at', IncomingLetter::query(), 'completed_at'),
                'perjalanan' => $this->series('Perjalanan Dinas', 'Berangkat', 'LPJ masuk', 'travel', $travels, 'departure_at', $travels, 'reported_at'),
            ],
            'table' => $this->requestTable($types),
        ];
    }

    private function inventory(Collection $counts): array
    {
        $loans = AssetLoan::query();
        $requests = StockRequest::query();

        return [
            'kpis' => [
                $this->metric('Peminjaman Aset', $counts['admin.inventaris.loans.index'].' perlu ditindak', '#2563eb', 'box', 'admin.inventaris.loans.index', $loans),
                $this->metric('Permintaan ATK', $counts['admin.inventaris.stock-requests.index'].' siap dikeluarkan', '#d946ef', 'file', 'admin.inventaris.stock-requests.index', $requests),
                $this->metric('Aset Kembali', AssetLoan::withStatus('overdue')->count().' terlambat kembali', '#10b981', 'check', 'admin.inventaris.loans.index', $loans, 'returned_at'),
                $this->metric('ATK Keluar', $counts['admin.inventaris.supply-items.index'].' barang stoknya menipis', '#f59e0b', 'archive', 'admin.inventaris.supply-items.index', StockTransaction::where('type', 'out'), 'created_at', '-quantity'),
            ],
            'series' => [
                'pinjaman' => $this->series('Peminjaman', 'Peminjaman', 'Dikembalikan', 'box', $loans, 'created_at', $loans, 'returned_at'),
                'atk' => $this->series('Permintaan ATK', 'Permintaan', 'Disetujui', 'file', $requests, 'created_at', $requests, 'approved_at'),
                'stok' => $this->series('Mutasi Stok', 'Mutasi', 'Keluar', 'archive', StockTransaction::query(), 'created_at', StockTransaction::where('type', 'out'), 'created_at'),
            ],
            'table' => $this->requestTable(['asset-loan', 'stock-request'], null, 'Peminjaman & Permintaan ATK'),
        ];
    }

    private function archive(Collection $counts): array
    {
        $incoming = IncomingLetter::readyForArchive()->get()->map(fn ($letter) => $this->row($letter, $letter->agendaNumber(), 'Surat Masuk', $letter->completed_at ?? $letter->updated_at, 'Siap Diarsipkan', 'Belum didaftarkan', $letter->sender_name, $letter->subject, route('admin.arsip.ready-letters.index')));
        $outgoing = OutgoingLetter::with('createdBy')->readyForArchive()->get()->map(fn ($letter) => $this->row($letter, $letter->agendaNumber(), 'Surat Keluar', $letter->sent_at ?? $letter->updated_at, 'Siap Diarsipkan', 'Belum didaftarkan', $letter->createdBy?->name, $letter->subject, route('admin.arsip.ready-letters.index')));
        $records = ArchiveRecord::with(['registeredBy', 'classification'])->where(fn ($q) => $q->where('created_at', '>=', $this->since())->orWhere(fn ($q) => $q->withStatus('due')))->get()
            ->map(fn (ArchiveRecord $record) => $this->row($record, $record->archive_code, $record->classification?->name ?? 'Arsip', $record->created_at, $record->isDue() ? 'Habis Masa Aktif' : 'Diarsipkan', $record->statusLabel(), $record->registeredBy?->name, $record->title, route('admin.arsip.records.show', $record)));
        $all = ArchiveRecord::query();

        return [
            'kpis' => [
                $this->metric('Arsip Didaftarkan', number_format(ArchiveRecord::count(), 0, ',', '.').' arsip seluruhnya', '#2563eb', 'archive', 'admin.arsip.records.index', $all),
                $this->metric('Surat Masuk Selesai', $counts['admin.arsip.ready-letters.index'].' surat siap diarsipkan', '#d946ef', 'mail', 'admin.arsip.ready-letters.index', IncomingLetter::query(), 'completed_at'),
                $this->metric('Surat Keluar Terkirim', 'terkirim bulan ini', '#10b981', 'send', 'admin.arsip.ready-letters.index', OutgoingLetter::query(), 'sent_at'),
                $this->metric('Arsip Dimusnahkan', $counts['admin.arsip.records.index'].' habis masa aktif', '#f59e0b', 'clock', 'admin.arsip.records.index', $all, 'disposed_at'),
            ],
            'series' => [
                'arsip' => $this->series('Arsip', 'Arsip didaftarkan', 'Dimusnahkan', 'archive', $all, 'created_at', $all, 'disposed_at'),
                'masuk' => $this->series('Surat Masuk', 'Surat dicatat', 'Selesai', 'mail', IncomingLetter::query(), 'created_at', IncomingLetter::query(), 'completed_at'),
                'keluar' => $this->series('Surat Keluar', 'Surat dibuat', 'Terkirim', 'send', OutgoingLetter::query(), 'created_at', OutgoingLetter::query(), 'sent_at'),
            ],
            'table' => $this->table('Arsip Terbaru', 'Surat yang siap diarsipkan dan arsip 30 hari terakhir', 'No. Agenda / Arsip', 'Jenis', 'Petugas / Pengirim', $incoming->concat($outgoing)->concat($records),
                ['Siap Diarsipkan' => ['#3b82f6', 'clock'], 'Diarsipkan' => ['#10b981', 'check'], 'Habis Masa Aktif' => ['#ef4444', 'cross']]),
        ];
    }

    private function regionalAssets(Collection $counts): array
    {
        $assets = BmdAsset::where('bmd_status', '!=', 'deleted');
        $rows = $assets->clone()->with(['unit', 'room'])->latest()->latest('id')->limit(100)->get()
            ->map(fn (BmdAsset $asset) => $this->row($asset, $asset->bmd_code, $asset->groupLabel(), $asset->acquired_on ?? $asset->created_at, $asset->conditionLabel(), $asset->statusLabel(),
                $asset->holder_name ?? $asset->room?->name ?? $asset->unit?->name, $asset->name.', '.BmdAsset::rupiah($asset->acquisition_value), route('admin.barang-daerah.assets.show', $asset)));

        return [
            'kpis' => [
                $this->metric('Barang Dicatat', number_format($assets->count(), 0, ',', '.').' barang aktif', '#2563eb', 'bank', 'admin.barang-daerah.assets.index', $assets),
                $this->metric('Nilai Perolehan', 'total '.BmdAsset::rupiah($assets->sum('acquisition_value')), '#10b981', 'money', 'admin.barang-daerah.reports.index', $assets, 'created_at', 'acquisition_value', rupiah: true),
                $this->metric('Inventarisasi', BmdAsset::filtered('inventory_due')->count().' barang perlu dicek', '#f59e0b', 'check', 'admin.barang-daerah.assets.index', $assets, 'last_inventoried_on'),
                $this->metric('Mutasi Barang', $counts['admin.barang-daerah.assets.index'].' belum digolongkan', '#d946ef', 'pulse', 'admin.barang-daerah.reports.index', BmdTransaction::query()),
            ],
            'series' => [
                'barang' => $this->series('Barang Dicatat', 'Barang dicatat', 'Diinventarisasi', 'bank', $assets, 'created_at', $assets, 'last_inventoried_on'),
                'mutasi' => $this->series('Mutasi', 'Mutasi', 'Perolehan', 'pulse', BmdTransaction::query(), 'created_at', BmdTransaction::where('type', 'acquisition'), 'created_at'),
            ],
            'table' => $this->table('Barang Terbaru', '100 barang yang terakhir dicatat', 'NIBAR', 'Golongan', 'Pemegang / Lokasi', $rows,
                ['Baik' => ['#10b981', 'check'], 'Rusak Ringan' => ['#f59e0b', 'clock'], 'Rusak Berat' => ['#ef4444', 'cross']]),
        ];
    }

    private function vehicles(Collection $counts): array
    {
        $types = ['vehicle-request' => VehicleRequest::class];
        $trips = VehicleAssignment::released()->where('status', '!=', 'declined');
        $expenses = VehicleExpense::where('status', '!=', 'rejected');

        return [
            'kpis' => [
                $this->metric('Permohonan', $counts['admin.kendaraan.requests.index'].' perlu ditugaskan', '#2563eb', 'file', 'admin.kendaraan.requests.index', VehicleRequest::query()),
                $this->metric('Perjalanan', 'berangkat bulan ini', '#10b981', 'car', 'admin.kendaraan.requests.index', $trips, 'planned_start_at'),
                $this->metric('BBM Terpakai', 'liter bulan ini', '#f59e0b', 'fuel', 'admin.kendaraan.expenses.index', $expenses->clone()->where('type', 'fuel'), 'spent_on', 'liters', unit: ' L'),
                $this->metric('Biaya Kendaraan', $counts['admin.kendaraan.expenses.index'].' bukti perlu diperiksa', '#d946ef', 'money', 'admin.kendaraan.expenses.index', $expenses, 'spent_on', 'cost', rupiah: true),
            ],
            'series' => [
                'permohonan' => $this->requestSeries($types),
                'perjalanan' => $this->series('Perjalanan', 'Perjalanan', 'Kembali', 'car', $trips, 'planned_start_at', $trips, 'actual_end_at'),
                'biaya' => $this->series('BBM & Biaya', 'Biaya dicatat', 'Diverifikasi', 'fuel', $expenses, 'spent_on', $expenses, 'verified_at'),
            ],
            'table' => $this->requestTable(['vehicle-request', 'vehicle-expense'], null, 'Permohonan & Biaya Kendaraan'),
        ];
    }

    private function treasurer(): array
    {
        $cash = CashRequest::query();
        $expenses = VehicleExpense::query();
        $toPay = CashRequest::where('status', 'approved');
        $reported = CashRequest::where('status', 'reported');
        $vehicleToPay = VehicleExpense::where('status', 'approved');
        $cashRows = CashRequest::with('requester')->whereIn('status', ['approved', 'paid', 'reported', 'settled'])
            ->where(fn ($q) => $q->where('status', '!=', 'settled')->orWhere('settled_on', '>=', $this->since()))->get()
            ->map(fn (CashRequest $request) => $this->row($request, $request->request_number, CashRequest::KIND_LABELS[$request->kind] ?? 'Pengajuan Uang', $request->approved_at ?? $request->created_at,
                ['paid' => 'Belum LPJ', 'settled' => 'Selesai'][$request->status] ?? 'Perlu Diproses', $request->statusLabel(), $request->requester?->name,
                $request->purpose.', '.VehicleExpense::rupiah($request->amount), route('admin.keuangan.cash-requests.index', ['q' => $request->request_number])));
        $expenseRows = VehicleExpense::with(['recorder', 'vehicle'])->where(fn ($q) => $q->where('status', 'approved')->orWhere(fn ($q) => $q->where('status', 'paid')->where('paid_on', '>=', $this->since())))->get()
            ->map(fn (VehicleExpense $expense) => $this->row($expense, 'BIAYA-'.$expense->id, 'Biaya Kendaraan', $expense->approved_at ?? $expense->created_at,
                $expense->status === 'paid' ? 'Selesai' : 'Perlu Diproses', $expense->statusLabel(), $expense->recorder?->name,
                VehicleExpense::TYPE_LABELS[$expense->type].' '.$expense->vehicle?->license_plate.', '.VehicleExpense::rupiah($expense->cost), route('admin.keuangan.vehicle-payments.index')));

        return [
            'kpis' => [
                $this->metric('Uang Dibayarkan', $toPay->count().' perlu dibayar, '.VehicleExpense::rupiah($toPay->sum('amount')), '#2563eb', 'money', 'admin.keuangan.cash-requests.index', $cash, 'paid_on', 'amount', rupiah: true),
                $this->metric('LPJ Masuk', $reported->count().' perlu diperiksa, '.VehicleExpense::rupiah($reported->sum('used_amount')), '#d946ef', 'file', 'admin.keuangan.cash-requests.index', $cash, 'reported_at'),
                $this->metric('Biaya Kendaraan', $vehicleToPay->count().' perlu dibayar, '.VehicleExpense::rupiah($vehicleToPay->sum('cost')), '#f59e0b', 'car', 'admin.keuangan.vehicle-payments.index', $expenses, 'paid_on', 'cost', rupiah: true),
                $this->metric('Selesai Diperiksa', CashRequest::where('status', 'paid')->count().' panjar belum ada LPJ', '#10b981', 'check', 'admin.keuangan.cash-requests.index', $cash, 'settled_on'),
            ],
            'series' => [
                'uang' => $this->series('Pengajuan Uang', 'Disetujui pejabat', 'Dibayar', 'money', $cash, 'approved_at', $cash, 'paid_on'),
                'lpj' => $this->series('LPJ', 'LPJ masuk', 'Selesai', 'file', $cash, 'reported_at', $cash, 'settled_on'),
                'kendaraan' => $this->series('Biaya Kendaraan', 'Disetujui pejabat', 'Dibayar', 'car', $expenses, 'approved_at', $expenses, 'paid_on'),
            ],
            'table' => $this->table('Pembayaran Terbaru', 'Semua yang belum tuntas dan yang selesai 30 hari terakhir', 'Nomor', 'Jenis', 'Pemohon', $cashRows->toBase()->concat($expenseRows),
                ['Perlu Diproses' => ['#3b82f6', 'clock'], 'Belum LPJ' => ['#f59e0b', 'file'], 'Selesai' => ['#10b981', 'check']]),
        ];
    }

    private function facilities(Collection $counts): array
    {
        $bookings = RoomBooking::query();
        $used = RoomBooking::whereIn('status', [...RoomBooking::HOLDING_STATUSES, 'completed']);

        return [
            'kpis' => [
                $this->metric('Booking Masuk', RoomBooking::where('status', 'submitted')->count().' menunggu pejabat', '#2563eb', 'calendar', 'admin.fasilitas.bookings.index', $bookings),
                $this->metric('Ruangan Dipakai', $counts['admin.fasilitas.bookings.index'].' perlu disiapkan atau diperiksa', '#10b981', 'room', 'admin.fasilitas.schedule.index', $used, 'starts_at'),
                $this->metric('Peserta', 'memakai ruangan bulan ini', '#f59e0b', 'users', 'admin.fasilitas.bookings.index', $used, 'starts_at', 'attendee_count'),
                $this->metric('Selesai Diperiksa', 'ruangan bulan ini', '#d946ef', 'check', 'admin.fasilitas.bookings.index', $bookings, 'completed_at'),
            ],
            'series' => [
                'booking' => $this->requestSeries(['room-booking' => RoomBooking::class]),
                'pemakaian' => $this->series('Pemakaian', 'Ruangan dipakai', 'Diperiksa', 'room', $used, 'starts_at', $bookings, 'completed_at'),
                'persiapan' => $this->series('Persiapan', 'Booking disetujui', 'Disiapkan', 'check', $bookings, 'approved_at', $bookings, 'prepared_at'),
            ],
            'table' => $this->requestTable(['room-booking'], null, 'Booking Terbaru'),
        ];
    }

    private function protocol(Collection $counts): array
    {
        $events = Event::query();
        $held = Event::whereIn('status', ['approved', 'completed']);
        $tasks = EventTask::whereHas('event', fn ($q) => $q->whereIn('status', ['approved', 'completed']));

        return [
            'kpis' => [
                $this->metric('Kegiatan Diajukan', Event::where('status', 'submitted')->count().' menunggu pejabat', '#2563eb', 'file', 'admin.protokol.events.index', $events),
                $this->metric('Kegiatan Berjalan', $counts['admin.protokol.events.index'].' perlu laporan', '#10b981', 'calendar', 'admin.protokol.events.index', $held, 'starts_at'),
                $this->metric('Tamu Hadir', 'menurut laporan kegiatan', '#f59e0b', 'users', 'admin.protokol.events.index', Event::where('status', 'completed'), 'starts_at', 'actual_attendees'),
                $this->metric('Tugas Selesai', $tasks->clone()->where('status', '!=', 'completed')->count().' belum selesai', '#d946ef', 'check', 'admin.protokol.events.index', $tasks, 'completed_at'),
            ],
            'series' => [
                'kegiatan' => $this->series('Kegiatan', 'Kegiatan', 'Dilaporkan', 'calendar', $held, 'starts_at', $events, 'completed_at'),
                'pengajuan' => $this->requestSeries(['event' => Event::class]),
                'tugas' => $this->series('Tugas Panitia', 'Tugas dibuat', 'Selesai', 'check', $tasks, 'created_at', $tasks, 'completed_at'),
            ],
            'table' => $this->requestTable(['event'], null, 'Kegiatan Terbaru'),
        ];
    }

    private function travel(Collection $counts): array
    {
        $requests = OfficialTravelRequest::query();
        $gone = OfficialTravelRequest::whereIn('status', ['approved', 'reported', 'completed']);

        return [
            'kpis' => [
                $this->metric('Permohonan', $counts['admin.perjalanan-dinas.requests.index'].' perlu diperiksa', '#2563eb', 'file', 'admin.perjalanan-dinas.requests.index', $requests),
                $this->metric('Keberangkatan', 'berangkat bulan ini', '#10b981', 'travel', 'admin.perjalanan-dinas.requests.index', $gone, 'departure_at'),
                $this->metric('Surat Tugas Terbit', 'disetujui bulan ini', '#d946ef', 'check', 'admin.perjalanan-dinas.requests.index', $gone, 'approved_at'),
                $this->metric('LPJ Masuk', OfficialTravelRequest::withStatus('report')->count().' belum ada LPJ', '#f59e0b', 'money', 'admin.perjalanan-dinas.requests.index', $requests, 'reported_at'),
            ],
            'series' => [
                'permohonan' => $this->requestSeries(['travel-request' => OfficialTravelRequest::class]),
                'keberangkatan' => $this->series('Keberangkatan', 'Berangkat', 'Kembali', 'travel', $gone, 'departure_at', $gone, 'return_at'),
                'lpj' => $this->series('Surat Tugas & LPJ', 'Surat tugas terbit', 'LPJ masuk', 'money', $gone, 'approved_at', $requests, 'reported_at'),
            ],
            'table' => $this->requestTable(['travel-request'], null, 'Perjalanan Dinas Terbaru'),
        ];
    }

    private function correspondence(): array
    {
        $recent = fn (array $finished) => fn ($q) => $q->whereNotIn('status', $finished)->orWhere('created_at', '>=', $this->since());
        $incoming = IncomingLetter::where($recent(['completed', 'archived']))->get()->map(fn (IncomingLetter $letter) => $this->row($letter, $letter->agendaNumber(), 'Surat Masuk', $letter->received_at,
            ['registered' => 'Perlu Ditindak', 'completed' => 'Selesai', 'archived' => 'Selesai'][$letter->status] ?? 'Diproses', $letter->statusLabel(), $letter->sender_name, $letter->subject, route('admin.persuratan.incoming-letters.show', $letter)));
        $outgoing = OutgoingLetter::where($recent(['sent']))->get()->map(fn (OutgoingLetter $letter) => $this->row($letter, $letter->agendaNumber(), 'Surat Keluar', $letter->created_at,
            ['submitted' => 'Diproses', 'sent' => 'Selesai'][$letter->status] ?? 'Perlu Ditindak', $letter->statusLabel(), $letter->recipient_name, $letter->subject, route('admin.persuratan.outgoing-letters.show', $letter)));

        return [
            'kpis' => [
                $this->metric('Surat Masuk', IncomingLetter::where('status', 'registered')->count().' belum diteruskan', '#2563eb', 'mail', 'admin.persuratan.incoming-letters.index', IncomingLetter::query()),
                $this->metric('Surat Keluar', OutgoingLetter::where('status', 'approved')->count().' siap dikirim', '#d946ef', 'send', 'admin.persuratan.outgoing-letters.index', OutgoingLetter::query()),
                $this->metric('Disposisi', LetterDisposition::overdue()->count().' lewat tenggat', '#f59e0b', 'pulse', 'disposition-tracking', LetterDisposition::query()),
                $this->metric('Surat Selesai', 'surat masuk tuntas bulan ini', '#10b981', 'check', 'admin.persuratan.incoming-letters.index', IncomingLetter::query(), 'completed_at'),
            ],
            'series' => [
                'masuk' => $this->series('Surat Masuk', 'Surat dicatat', 'Selesai', 'mail', IncomingLetter::query(), 'created_at', IncomingLetter::query(), 'completed_at'),
                'keluar' => $this->series('Surat Keluar', 'Surat dibuat', 'Terkirim', 'send', OutgoingLetter::query(), 'created_at', OutgoingLetter::query(), 'sent_at'),
                'disposisi' => $this->series('Disposisi', 'Disposisi dibuat', 'Diperiksa', 'pulse', LetterDisposition::query(), 'created_at', LetterDisposition::query(), 'reviewed_at'),
            ],
            'table' => $this->table('Surat Terbaru', 'Semua yang belum selesai dan 30 hari terakhir', 'No. Agenda', 'Jenis', 'Pengirim / Tujuan', $incoming->toBase()->concat($outgoing),
                ['Perlu Ditindak' => ['#3b82f6', 'clock'], 'Diproses' => ['#f59e0b', 'pulse'], 'Selesai' => ['#10b981', 'check']]),
        ];
    }

    // ---------------------------------------------------------------- kartu data dan grafik

    private function since(): CarbonInterface
    {
        return today()->subDays(self::DAYS - 1);
    }

    /** @return Collection<string, int|float> tanggal => jumlah */
    private function perDay(Builder $query, string $column = 'created_at', ?string $sum = null): Collection
    {
        return $query->clone()->toBase()->where($column, '>=', $this->since())
            ->selectRaw("date({$column}) as day, ".($sum ? "sum({$sum})" : 'count(*)').' as total')->groupByRaw("date({$column})")->pluck('total', 'day')->map(fn ($total) => $total + 0);
    }

    /** @return list<int|float> sepuluh hari terakhir */
    private function spark(Collection $perDay): array
    {
        return collect(range(9, 0))->map(fn (int $ago) => $perDay->get(today()->subDays($ago)->toDateString(), 0))->all();
    }

    /** @return array{int|float, int|float} bulan ini sampai sekarang, dan rentang tanggal yang sama bulan lalu */
    private function compare(Closure $total): array
    {
        return [
            $total([now()->startOfMonth(), now()]),
            $total([now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()]),
        ];
    }

    /** Kartu data dari satu tabel: jumlah baris, atau jumlah "$sum" bila diisi. */
    private function metric(string $title, string $note, string $color, string $icon, string $route, Builder $query, string $column = 'created_at', ?string $sum = null, string $unit = '', bool $rupiah = false, bool $lowerIsBetter = false): array
    {
        $total = function (array $range) use ($query, $column, $sum) {
            $rows = $query->clone()->toBase()->whereBetween($column, $range);

            return $sum ? (float) $rows->selectRaw("sum({$sum}) as total")->value('total') : $rows->count();
        };

        return $this->kpi($title, $note, $color, $icon, $route, $this->spark($this->perDay($query, $column, $sum)), $this->compare($total), $unit, $rupiah, $lowerIsBetter);
    }

    /** @param  array<string, class-string<Model>>  $types */
    private function requestMetric(string $title, string $note, string $route, array $types, ?Closure $scope = null): array
    {
        $queries = $this->queries($types, $scope);

        return $this->kpi($title, $note, '#2563eb', 'file', $route, $this->spark($this->requestsPerDay($queries)),
            $this->compare(fn (array $range) => $queries->sum(fn (Builder $query) => $query->clone()->whereBetween('created_at', $range)->count())));
    }

    /**
     * @param  list<int|float>  $spark
     * @param  array{int|float, int|float}  $counts  bulan ini, bulan lalu
     * @return array<string, mixed>
     */
    private function kpi(string $title, string $note, string $color, string $icon, string $route, array $spark, array $counts, string $unit = '', bool $rupiah = false, bool $lowerIsBetter = false): array
    {
        [$now, $before] = $counts;
        $diff = $now - $before;

        return [
            't' => $title, 'v' => $rupiah ? self::shortRupiah($now) : number_format($now, 0, ',', '.'), 'u' => $unit, 's' => $note, 'c' => $color, 'ic' => $icon, 'sp' => $spark, 'url' => route($route),
            'd' => match (true) {
                $diff == 0 => 'Tetap',
                $before == 0 => $rupiah ? 'Baru' : '+'.number_format($diff, 0, ',', '.'),
                default => ($diff > 0 ? '+' : '-').number_format(abs($diff) / abs($before) * 100, 0, ',', '.').'%',
            },
            'dir' => $diff <=> 0,
            'good' => $diff == 0 ? null : ($diff > 0) !== $lowerIsBetter,
        ];
    }

    private static function shortRupiah(float $value): string
    {
        return 'Rp '.match (true) {
            $value >= 1e9 => number_format($value / 1e9, 1, ',', '.').' M',
            $value >= 1e6 => number_format($value / 1e6, 1, ',', '.').' jt',
            default => number_format($value, 0, ',', '.'),
        };
    }

    /**
     * Jumlah per hari selama 30 hari. "v" adalah yang diproses pada hari itu.
     *
     * @return array{label: string, desc: string, processed: string, ic: string, days: list<array{date: string, n: int, v: int}>}
     */
    private function series(string $label, string $desc, string $processed, string $icon, Builder $query, string $column, Builder $processedQuery, string $processedColumn): array
    {
        return ['label' => $label, 'desc' => $desc, 'processed' => $processed, 'ic' => $icon,
            'days' => $this->fill($this->perDay($query, $column), $this->perDay($processedQuery, $processedColumn))];
    }

    /** @param  array<string, class-string<Model>>  $types */
    private function requestSeries(array $types, ?Closure $scope = null): array
    {
        $queries = $this->queries($types, $scope);
        $decisions = ApprovalLog::where(function ($q) use ($queries) {
            foreach ($queries as $query) {
                $q->orWhere(fn ($q) => $q->where('subject_type', $query->getModel()::class)->whereIn('subject_id', $query->clone()->select('id')));
            }
        });

        return ['label' => 'Pengajuan', 'desc' => 'Pengajuan masuk', 'processed' => 'Diputuskan', 'ic' => 'file',
            'days' => $this->fill($this->requestsPerDay($queries), $this->perDay($decisions))];
    }

    /** @return Collection<int, Builder> */
    private function queries(array $types, ?Closure $scope): Collection
    {
        return collect($types)->values()->map(fn (string $class) => $scope ? $scope($class::query()) : $class::query());
    }

    private function requestsPerDay(Collection $queries): Collection
    {
        $total = collect();
        foreach ($queries as $query) {
            foreach ($this->perDay($query) as $date => $count) {
                $total[$date] = ($total[$date] ?? 0) + $count;
            }
        }

        return $total;
    }

    /** @return list<array{date: string, n: int, v: int}> */
    private function fill(Collection $counts, Collection $processed): array
    {
        return collect(range(self::DAYS - 1, 0))->map(function (int $ago) use ($counts, $processed) {
            $date = today()->subDays($ago)->toDateString();

            return ['date' => $date, 'n' => $counts->get($date, 0), 'v' => $processed->get($date, 0)];
        })->all();
    }

    // ---------------------------------------------------------------- tabel

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @param  array<string, array{string, string}>  $groups  status => [warna, ikon]
     */
    private function table(string $title, string $sub, string $number, string $category, string $person, Collection $rows, array $groups): array
    {
        return [
            'title' => $title, 'sub' => $sub, 'number' => $number, 'category' => $category, 'person' => $person,
            'groups' => collect($groups)->map(fn (array $group, string $name) => ['name' => $name, 'color' => $group[0], 'icon' => $group[1]])->values()->all(),
            'rows' => $rows->toBase()->sortByDesc('at')->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function row(Model $model, ?string $number, string $category, CarbonInterface $at, string $status, string $stage, ?string $who, ?string $note, string $url): array
    {
        return [
            'id' => class_basename($model).$model->getKey(), 'no' => $number ?: '#'.$model->getKey(), 'cat' => $category,
            'at' => $at->timestamp, 'date' => $at->toDateString(), 'status' => $status, 'stage' => $stage, 'who' => $who ?? '-', 'note' => $note ?: '-', 'url' => $url,
        ];
    }

    /**
     * Semua pengajuan yang masih menunggu, ditambah yang masuk 30 hari terakhir.
     *
     * @param  list<string>  $types
     */
    private function requestTable(array $types, ?Closure $scope = null, string $title = 'Pengajuan Terbaru'): array
    {
        // [kategori, relasi pemohon, relasi lain, fungsi: nomor, keterangan]
        $describe = [
            'asset-loan' => ['Peminjaman Aset', 'requester', ['asset'], fn ($r) => [$r->loan_number, $r->purpose ?: $r->asset?->name]],
            'vehicle-request' => ['Kendaraan Dinas', 'requester', [], fn ($r) => [$r->request_number, $r->purpose.' ke '.$r->destination]],
            'room-booking' => ['Booking Ruangan', 'requester', ['room'], fn ($r) => [$r->booking_number, $r->room?->name.': '.$r->purpose]],
            'stock-request' => ['Permintaan ATK', 'requester', [], fn ($r) => [$r->request_number, $r->purpose]],
            'travel-request' => ['Perjalanan Dinas', 'requester', [], fn ($r) => [$r->request_number, $r->purpose]],
            'vehicle-expense' => ['Biaya Kendaraan', 'recorder', ['vehicle'], fn ($r) => ['BIAYA-'.$r->id, VehicleExpense::TYPE_LABELS[$r->type].' '.$r->vehicle?->license_plate.', '.VehicleExpense::rupiah($r->cost)]],
            'cash-request' => ['Pengajuan Uang', 'requester', [], fn ($r) => [$r->request_number, $r->purpose.', '.VehicleExpense::rupiah($r->amount)]],
            'event' => ['Kegiatan', 'coordinator', [], fn ($r) => [$r->event_number, $r->title]],
        ];
        $statuses = ['submitted' => 'Menunggu', 'verified' => 'Menunggu', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'];

        $rows = collect($types)->flatMap(function (string $type) use ($describe, $scope, $statuses) {
            [$category, $applicant, $relations, $text] = $describe[$type];
            $query = RequestApproval::TYPES[$type]::with([$applicant, ...$relations])
                ->where(fn ($q) => $q->whereIn('status', ['submitted', 'verified'])->orWhere('created_at', '>=', $this->since()));

            return ($scope ? $scope($query) : $query)->get()->toBase()->map(function (Model $request) use ($type, $category, $applicant, $text, $statuses) {
                [$number, $note] = $text($request);
                $stage = method_exists($request, 'statusLabel') ? $request->statusLabel() : ($request::STATUS_LABELS[$request->status] ?? $request->status);

                return $this->row($request, $number, $category, $request->created_at, $statuses[$request->status] ?? 'Disetujui', $stage, $request->{$applicant}?->name, $note, $this->requestUrl($type, $request));
            });
        });

        return $this->table($title, 'Semua yang masih menunggu dan yang masuk 30 hari terakhir', 'No. Pengajuan', 'Kategori', 'Pemohon', $rows, self::REQUEST_GROUPS);
    }

    /** Halaman yang boleh dibuka role ini untuk satu pengajuan. */
    private function requestUrl(string $type, Model $request): string
    {
        return match (true) {
            in_array($this->role, ['kepala_bagian', 'kasubbag'], true) => route('pejabat.approvals.index'),
            $this->role === 'auditor' => route('auditor.reports.'.['asset-loan' => 'loans', 'stock-request' => 'stock', 'vehicle-request' => 'vehicles', 'room-booking' => 'bookings', 'travel-request' => 'travel'][$type]),
            $this->role === 'pegawai' => $type === 'cash-request' ? route('pegawai.cash-requests.index') : route("pegawai.{$type}s.show", $request),
            default => match ($type) {
                'asset-loan' => route('admin.inventaris.loans.show', $request),
                'vehicle-request' => route('admin.kendaraan.requests.show', $request),
                'room-booking' => route('admin.fasilitas.bookings.show', $request),
                'stock-request' => route('admin.inventaris.stock-requests.index', ['q' => $request->request_number]),
                'travel-request' => route('admin.perjalanan-dinas.requests.show', $request),
                'vehicle-expense' => route('admin.kendaraan.expenses.index', ['q' => $request->vehicle?->license_plate]),
                // Bendahara baru melihat pengajuan uang setelah disetujui.
                'cash-request' => in_array($request->status, ['submitted', 'rejected', 'cancelled'], true) ? route('pejabat.approvals.index') : route('admin.keuangan.cash-requests.index', ['q' => $request->request_number]),
                'event' => route('admin.protokol.events.show', $request),
            },
        };
    }

    // ---------------------------------------------------------------- jadwal

    /**
     * Jadwal minggu ini, Senin sampai Minggu. Pengemudi melihat perjalanannya sendiri,
     * role lain melihat kegiatan kantor ditambah jadwal yang menjadi urusannya.
     *
     * @return list<list<array<string, mixed>>>
     */
    private function schedule(): array
    {
        $monday = now()->startOfWeek();
        $items = collect()->concat($this->role === 'pengemudi' ? [] : $this->eventItems($monday))->concat($this->bookingItems($monday))
            ->concat($this->role === 'super_admin' ? [] : $this->tripItems($monday))->concat($this->role === 'super_admin' ? [] : $this->travelItems($monday))->sortBy('start');

        return collect(range(0, 6))->map(function (int $index) use ($items, $monday) {
            $day = $monday->copy()->addDays($index);
            $next = $day->copy()->addDay();

            return $items->filter(fn ($item) => $item['start']->lt($next) && $item['end']->gt($day))->map(fn ($item) => [
                'time' => $item['start']->lt($day) ? '00:00' : $item['start']->format('H:i'),
                'until' => $item['end']->gte($next) ? '24:00' : $item['end']->format('H:i'),
                'title' => $item['title'], 'place' => $item['place'], 'unit' => $item['unit'], 'url' => $item['url'],
                'state' => min($item['end'], $next)->isPast() ? 'done' : (max($item['start'], $day)->isPast() ? 'now' : 'next'),
            ])->values()->all();
        })->all();
    }

    private function thisWeek(CarbonInterface $monday, string $start = 'starts_at', string $end = 'ends_at'): Closure
    {
        return fn ($query) => $query->where($start, '<', $monday->copy()->addWeek())->where($end, '>', $monday);
    }

    private function eventItems(CarbonInterface $monday): Collection
    {
        $canOpen = in_array($this->role, ['super_admin', 'admin_protokol'], true);

        return Event::with(['room', 'roomBooking.room'])->whereIn('status', ['approved', 'completed'])->where($this->thisWeek($monday))->get()->toBase()
            ->map(fn (Event $event) => ['title' => $event->title, 'place' => $event->place(), 'unit' => 'Kegiatan', 'start' => $event->starts_at, 'end' => $event->ends_at, 'url' => $canOpen ? route('admin.protokol.events.show', $event) : null]);
    }

    private function bookingItems(CarbonInterface $monday): Collection
    {
        $all = in_array($this->role, ['super_admin', 'admin_fasilitas'], true);

        // Ruangan yang dipesan untuk kegiatan sudah tampil lewat kegiatannya.
        return RoomBooking::with('room')->whereIn('status', [...RoomBooking::HOLDING_STATUSES, 'completed'])->where($this->thisWeek($monday))
            ->when(! $all, fn ($q) => $q->where('requester_user_id', $this->user->id))
            ->whereNotIn('id', Event::whereNotNull('room_booking_id')->select('room_booking_id'))->get()->toBase()
            ->map(fn (RoomBooking $booking) => ['title' => $booking->purpose, 'place' => $booking->room?->name ?? '-', 'unit' => 'Ruangan', 'start' => $booking->starts_at, 'end' => $booking->ends_at,
                'url' => $all ? route('admin.fasilitas.bookings.show', $booking) : ($this->canRequest('room-bookings') ? route('pegawai.room-bookings.show', $booking) : null)]);
    }

    private function tripItems(CarbonInterface $monday): Collection
    {
        return VehicleAssignment::with(['request', 'vehicle'])->released()->where('status', '!=', 'declined')->where($this->thisWeek($monday, 'planned_start_at', 'planned_end_at'))
            ->when($this->role === 'pengemudi', fn ($q) => $q->where('driver_user_id', $this->user->id))
            ->when(! in_array($this->role, ['pengemudi', 'admin_kendaraan'], true), fn ($q) => $q->whereHas('request', fn ($q) => $q->where('requester_user_id', $this->user->id)))->get()->toBase()
            ->map(fn (VehicleAssignment $trip) => ['title' => $trip->request->purpose, 'place' => $trip->request->destination, 'unit' => $trip->vehicle?->license_plate ?? 'Kendaraan', 'start' => $trip->planned_start_at, 'end' => $trip->planned_end_at,
                'url' => match (true) {
                    $this->role === 'pengemudi' => route('pengemudi.tasks.show', $trip),
                    $this->role === 'admin_kendaraan' => route('admin.kendaraan.requests.show', $trip->request),
                    $this->canRequest('vehicle-requests') => route('pegawai.vehicle-requests.show', $trip->request),
                    default => null,
                }]);
    }

    private function travelItems(CarbonInterface $monday): Collection
    {
        $all = $this->role === 'admin_perjalanan_dinas';

        return OfficialTravelRequest::whereIn('status', ['approved', 'reported', 'completed'])->where($this->thisWeek($monday, 'departure_at', 'return_at'))
            ->when(! $all, fn ($q) => $q->involving($this->user))->get()->toBase()
            ->map(fn (OfficialTravelRequest $travel) => ['title' => $travel->purpose, 'place' => $travel->place(), 'unit' => 'Dinas Luar', 'start' => $travel->departure_at, 'end' => $travel->return_at,
                'url' => $all ? route('admin.perjalanan-dinas.requests.show', $travel) : ($this->canRequest('travel-requests') ? route('pegawai.travel-requests.show', $travel) : null)]);
    }

    /** @var list<string>|null */
    private ?array $requestMenus = null;

    private function canRequest(string $menu): bool
    {
        return in_array($menu, $this->requestMenus ??= RequestMenus::for($this->user), true);
    }

    // ---------------------------------------------------------------- banner, menu, notifikasi, orang

    /** @return array{text: string, label: string, url: string} */
    private function banner(Collection $counts): array
    {
        if ($this->role === 'super_admin') {
            $decidable = $counts['pejabat.approvals.index'];
            $threats = $counts['super-admin.security.index'];
            $toSecurity = ! $decidable && $threats;

            return [
                'text' => ($decidable ? $decidable.' pengajuan menunggu keputusan Anda.' : 'Tidak ada pengajuan yang menunggu keputusan Anda.').' '.($threats ? $threats.' kejadian keamanan belum ditangani.' : 'Tidak ada kejadian keamanan yang perlu ditangani.'),
                'label' => $toSecurity ? 'Periksa Keamanan' : 'Tinjau Pengajuan', 'url' => route($toSecurity ? 'super-admin.security.index' : 'pejabat.approvals.index'),
            ];
        }
        if ($this->role === 'auditor') {
            return ['text' => 'Data persuratan, inventaris, kendaraan, ruangan, dan perjalanan dinas siap diperiksa.', 'label' => 'Buka Laporan', 'url' => route('auditor.reports.index')];
        }

        $waiting = collect(self::TASKS)->filter(fn ($task, string $route) => $counts->get($route, 0) > 0);
        if ($waiting->isEmpty()) {
            $main = self::ROLE_MENUS[$this->role][0] ?? 'pegawai.room-bookings.index';

            return ['text' => 'Tidak ada pekerjaan yang menunggu. Semua sudah Anda selesaikan.', 'label' => 'Buka '.self::MENUS[$main][0], 'url' => route($main)];
        }

        return [
            'text' => $waiting->take(2)->map(fn (array $task, string $route) => $counts[$route].' '.$task[2])->join(', ').'.',
            'label' => 'Kerjakan Sekarang', 'url' => route($waiting->keys()->first()),
        ];
    }

    /** @return list<array{name: string, desc: string, icon: string, url: string}> */
    private function menus(): array
    {
        $routes = self::ROLE_MENUS[$this->role];
        if ($this->role !== 'super_admin' && $this->user->hasAnyRole(DispositionHierarchy::RECEIVER_ROLES)) {
            array_push($routes, 'dispositions.index', 'event-tasks.index');
        }
        $routes = [...$routes, ...array_map(fn (string $menu) => "pegawai.{$menu}.index", RequestMenus::for($this->user))];

        return collect($routes)->unique()->map(fn (string $route) => ['name' => self::MENUS[$route][0], 'desc' => self::MENUS[$route][1], 'icon' => self::MENUS[$route][2], 'url' => route($route)])
            ->push(['name' => 'Bantuan', 'desc' => 'Panduan', 'icon' => 'help', 'url' => '#'])->values()->all();
    }

    /**
     * Satu notifikasi untuk satu data yang menunggu tindakan. Disposisi ditambahkan lewat DispositionSummary.
     * "id" berubah bila datanya berubah, supaya notifikasi yang sudah dibaca muncul lagi sebagai baru.
     *
     * @return list<array<string, int|string>>
     */
    private function notifications(Collection $counts): array
    {
        $notifications = $this->approvalNotifications();
        foreach (TaskCounts::queries($this->user) as $route => $queries) {
            $isShown = $this->role === 'super_admin' ? in_array($route, self::SUPER_ADMIN_ALERTS, true) : ! in_array($route, self::DISPOSITION_ROUTES, true);
            if (! $isShown || ! $counts->get($route, 0)) {
                continue;
            }
            foreach ($queries as $query) {
                $latest = $query->with(RecordLabel::relations($query->getModel()))->latest($query->getModel()->getQualifiedUpdatedAtColumn())->limit(self::MAX_PER_TASK)->get();
                foreach ($latest as $item) {
                    $notifications[] = $this->notification($route, $item);
                }
            }
            if ($counts[$route] > self::MAX_PER_TASK) {
                $notifications[] = ['id' => "{$route}-semua-{$counts[$route]}", 'k' => self::TASKS[$route][0], 't' => self::TASKS[$route][1], 'd' => 'Lihat semua, ada '.$counts[$route].' data', 's' => '', 'at' => 0, 'u' => route($route)];
            }
        }

        return collect($notifications)->sortByDesc('at')->values()->all();
    }

    /** @return list<array<string, int|string>> */
    private function approvalNotifications(): array
    {
        if (! $this->user->hasAnyRole(DispositionHierarchy::DISPOSER_ROLES)) {
            return [];
        }

        return collect(RequestApproval::pendingItems($this->user))->flatMap(fn (Collection $items, string $type) => $items->map(fn (Model $item) => [
            'id' => "{$type}-{$item->getKey()}-{$item->updated_at?->timestamp}", 'k' => 'approve', 't' => self::APPROVAL_LABELS[$type],
            'd' => RecordLabel::title($item).' · '.RecordLabel::detail($item), 's' => $this->ago($item->created_at), 'at' => $item->created_at?->timestamp ?? 0,
            'u' => route('pejabat.approvals.index', ['status' => $type, 'q' => $item->requester?->name]),
        ]))->values()->all();
    }

    /** @return array<string, int|string> */
    private function notification(string $route, Model $item): array
    {
        $at = $item instanceof SecurityThreat ? $item->last_seen_at : $item->updated_at;
        [$icon, $title] = self::TASKS[$route];
        $show = fn (string $name) => route($name, $item);
        $find = fn (?string $term) => route($route, ['q' => $term]);

        return [
            'id' => "{$route}-{$item->getTable()}-{$item->getKey()}-{$at?->timestamp}", 'k' => $icon,
            't' => $item instanceof SecurityThreat ? $item->label() : $title,
            'd' => $item instanceof SecurityThreat
                ? 'Risiko '.mb_strtolower(SecurityThreat::SEVERITIES[$item->severity] ?? '-').', dari IP '.($item->ip_address ?? '-')
                : RecordLabel::title($item).' · '.RecordLabel::detail($item),
            's' => $this->ago($at), 'at' => $at?->timestamp ?? 0,
            'u' => match ($route) {
                'admin.arsip.ready-letters.index' => $find($item->subject),
                'event-tasks.index' => $find($item->task_title),
                'admin.inventaris.stock-requests.index', 'admin.keuangan.cash-requests.index', 'pegawai.cash-requests.index' => $find($item->request_number),
                'admin.kendaraan.expenses.index', 'admin.keuangan.vehicle-payments.index' => $find($item->vehicle?->license_plate),
                'super-admin.users.index' => $show('super-admin.users.edit'),
                default => $show(str_replace('.index', '.show', $route)),
            },
        ];
    }

    private function ago(?CarbonInterface $at): string
    {
        return $at?->locale('id')->diffForHumans() ?? '';
    }

    /**
     * Pengguna aktif yang sudah mengisi nomor HP. Selain super admin hanya melihat pejabat dan petugas layanan, bukan nomor semua pegawai.
     *
     * @return array{title: string, list: list<array<string, mixed>>}
     */
    private function contacts(): array
    {
        $service = $this->role === 'pengemudi'
            ? ['admin_kendaraan', 'kasubbag', 'kepala_bagian']
            : array_diff(array_keys(self::ROLES), ['super_admin', 'pegawai', 'pengemudi', 'auditor']);
        $users = User::with('roles')->withStatus('active')->whereNotNull('phone')->whereKeyNot($this->user->id)
            ->when($this->role !== 'super_admin', fn ($q) => $q->whereHas('roles', fn ($q) => $q->whereIn('code', $service)->whereNull('user_roles.revoked_at')))->orderBy('name')->get();

        return [
            'title' => $this->role === 'super_admin' ? 'Hubungi Pengguna' : 'Hubungi Petugas',
            'list' => $users->map(fn (User $contact) => $this->person($contact) + ['wa' => preg_replace('/^(\+62|62|0)/', '62', $contact->phone)])->all(),
        ];
    }

    /** Super admin melihat akun terbaru, role lain melihat rekan yang rolenya sama. */
    private function people(): array
    {
        if ($this->role === 'super_admin') {
            return ['title' => 'Pengguna Baru', 'list' => User::with('roles')->latest()->latest('id')->limit(8)->get()->map(fn (User $new) => $this->person($new) + [
                'email' => $new->email, 'url' => route('super-admin.users.edit', $new),
                'info' => [['Role', $new->roles->pluck('name')->join(', ') ?: 'Tanpa role'], ['Jabatan', $new->position ?? '-'], ['Status', User::STATUS_LABELS[$new->status()]], ['Akun dibuat', $new->created_at?->format('d-m-Y') ?? '-'], ['Terakhir masuk', $new->last_login_at?->format('d-m-Y H:i') ?? 'Belum pernah']],
            ])->all()];
        }

        $colleagues = User::with('roles')->withStatus('active')->whereKeyNot($this->user->id)
            ->whereHas('roles', fn ($q) => $q->where('code', $this->role)->whereNull('user_roles.revoked_at'))->orderBy('name')->limit(12)->get();

        return ['title' => 'Rekan '.self::ROLES[$this->role], 'list' => $colleagues->map(fn (User $colleague) => $this->person($colleague) + [
            'email' => $colleague->email, 'url' => null, 'info' => [['Role', $colleague->roles->pluck('name')->join(', ')], ['Jabatan', $colleague->position ?? '-']],
        ])->all()];
    }

    /** Foto orang lain hanya boleh dibuka super admin, jadi role lain mendapat inisial. */
    private function person(User $user): array
    {
        return [
            'name' => $user->name, 'role' => $user->roles->pluck('name')->join(', ') ?: 'Tanpa role', 'color' => self::COLORS[$user->id % count(self::COLORS)],
            'initials' => mb_strtoupper(collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->join('')),
            'photo' => $this->role === 'super_admin' ? $user->photoUrl() : null,
        ];
    }
}
