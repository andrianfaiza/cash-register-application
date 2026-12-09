<?php

namespace App\Http\Controllers;

use App\Exports\TransactionsExport;
use App\Models\LoginActivity;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasController extends Controller
{
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! auth()->attempt(['email' => $credentials['username'], 'password' => $credentials['password']], $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->withInput($request->only('username'));
        }

        $request->session()->regenerate();
        $request->session()->put('login_at', now()->toDateTimeString());
        LoginActivity::create([
            'user_id' => auth()->id(),
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'Berhasil',
            'logged_in_at' => now(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Tampilkan halaman auth (login & register) dengan tab yang sesuai.
     */
    public function showAuth(Request $request): View
    {
        return view('auth', [
            'mode' => $request->routeIs('register') ? 'register' : 'login',
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'foto' => 'no-profile.jpg',
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('login_at', now()->toDateTimeString());
        LoginActivity::create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => 'Berhasil',
            'logged_in_at' => now(),
        ]);

        return redirect()->intended(route('dashboard'));
    }

    public function dashboard(): View
    {
        $asOf = global_filter_date()->endOfDay();
        $successful = Transaction::query()
            ->where('status', 'Sukses')
            ->where('tanggal', '<=', $asOf);

        $pemasukan = (clone $successful)->where('tipe', 'masuk')->sum('nominal');
        $pengeluaran = (clone $successful)->where('tipe', 'keluar')->sum('nominal');
        $chartData = $this->buildCashflowSeries($asOf);

        $accounts = Transaction::query()
            ->select('rekening_id', DB::raw("SUM(CASE WHEN tipe = 'masuk' AND status = 'Sukses' THEN nominal ELSE 0 END) - SUM(CASE WHEN tipe = 'keluar' AND status = 'Sukses' THEN nominal ELSE 0 END) AS saldo"))
            ->where('status', 'Sukses')
            ->where('tanggal', '<=', $asOf)
            ->whereNotNull('rekening_id')
            ->groupBy('rekening_id')
            ->orderByDesc('saldo')
            ->get();
        $recentTransactions = (clone $successful)->latest('tanggal')->latest('id')->limit(5)->get();
        $activeProjects = Project::query()
            ->where('status', 'aktif')
            ->withSum(['transactions as spent' => fn ($query) => $query->where('tipe', 'keluar')->where('status', 'Sukses')->where('tanggal', '<=', $asOf)], 'nominal')
            ->latest()
            ->get();

        $totalProjectBudget = $activeProjects->sum('pagu_anggaran');
        $totalProjectSpent = $activeProjects->sum('spent');
        $avgProgress = $totalProjectBudget > 0 ? round(($totalProjectSpent / $totalProjectBudget) * 100) : 0;

        return view('dashboard', [
            'saldoKonsolidasi' => $pemasukan - $pengeluaran,
            'pemasukan' => $pemasukan,
            'pengeluaran' => $pengeluaran,
            'jumlahTransaksiMasuk' => (clone $successful)->where('tipe', 'masuk')->count(),
            'jumlahPosKeluar' => (clone $successful)->where('tipe', 'keluar')->count(),
            'chartData' => $chartData,
            'accounts' => $accounts,
            'recentTransactions' => $recentTransactions,
            'activeProjects' => $activeProjects,
            'totalProjectBudget' => $totalProjectBudget,
            'totalProjectSpent' => $totalProjectSpent,
            'avgProgress' => $avgProgress,
        ]);
    }

    /**
     * Build daily, weekly, and monthly cashflow series anchored to the active date.
     *
     * @return array{daily: array{labels: array<int, string>, masuk: array<int, int>, keluar: array<int, int>}, weekly: array{labels: array<int, string>, masuk: array<int, int>, keluar: array<int, int>}, monthly: array{labels: array<int, string>, masuk: array<int, int>, keluar: array<int, int>}}
     */
    private function buildCashflowSeries(Carbon $asOf): array
    {
        $end = $asOf->copy()->endOfDay();
        $monthlyStart = $end->copy()->startOfMonth()->subMonths(5)->startOfDay();

        $transactions = Transaction::query()
            ->where('status', 'Sukses')
            ->whereBetween('tanggal', [$monthlyStart, $end])
            ->get(['tipe', 'tanggal', 'nominal']);

        $sumBetween = function (Carbon $from, Carbon $to, string $type) use ($transactions): int {
            return (int) $transactions
                ->filter(fn (Transaction $transaction) => $transaction->tipe === $type
                    && $transaction->tanggal->betweenIncluded($from, $to))
                ->sum('nominal');
        };

        $daily = collect(range(6, 0))->map(function (int $offset) use ($end, $sumBetween) {
            $start = $end->copy()->subDays($offset)->startOfDay();
            $finish = $start->copy()->endOfDay();

            return [
                'label' => $start->translatedFormat('d M'),
                'masuk' => $sumBetween($start, $finish, 'masuk'),
                'keluar' => $sumBetween($start, $finish, 'keluar'),
            ];
        });

        $weekly = collect(range(4, 0))->map(function (int $offset) use ($end, $sumBetween) {
            $start = $end->copy()->startOfWeek()->subWeeks($offset);
            $finish = $start->copy()->endOfWeek();

            return [
                'label' => $start->translatedFormat('d M'),
                'masuk' => $sumBetween($start, $finish, 'masuk'),
                'keluar' => $sumBetween($start, $finish, 'keluar'),
            ];
        });

        $monthly = collect(range(5, 0))->map(function (int $offset) use ($end, $sumBetween) {
            $start = $end->copy()->startOfMonth()->subMonths($offset);
            $finish = $start->copy()->endOfMonth();

            return [
                'label' => $start->translatedFormat('M Y'),
                'masuk' => $sumBetween($start, $finish, 'masuk'),
                'keluar' => $sumBetween($start, $finish, 'keluar'),
            ];
        });

        $serialize = fn ($series): array => [
            'labels' => $series->pluck('label')->values()->all(),
            'masuk' => $series->pluck('masuk')->values()->all(),
            'keluar' => $series->pluck('keluar')->values()->all(),
        ];

        return [
            'daily' => $serialize($daily),
            'weekly' => $serialize($weekly),
            'monthly' => $serialize($monthly),
        ];
    }

    public function transactions(Request $request): View
    {
        $asOf = global_filter_date()->endOfDay();
        $query = Transaction::query()->with('project')->where('tanggal', '<=', $asOf);
        $query->when($request->filled('rekening_id'), fn ($builder) => $builder->where('rekening_id', $request->string('rekening_id')));
        $query->when($request->filled('kategori'), fn ($builder) => $builder->where('kategori', $request->string('kategori')));
        $query->when($request->filled('status'), fn ($builder) => $builder->where('status', $request->string('status')));

        $transactions = $query->latest('tanggal')->latest('id')->paginate(15)->withQueryString();

        return view('transaksi.index', [
            'transactions' => $transactions,
            'transaksiData' => $transactions->getCollection()->map(fn (Transaction $t) => [
                'id' => $t->id,
                'tipe' => $t->tipe,
                'nominal' => $t->nominal,
                'tanggal' => $t->tanggal->format('Y-m-d'),
                'tanggal_formatted' => $t->tanggal->format('d M Y'),
                'kategori' => $t->kategori,
                'proyek_id' => $t->proyek_id,
                'proyek_nama' => data_get($t, 'project.nama_proyek') ?? 'Non-Proyek',
                'deskripsi' => $t->deskripsi,
                'rekening_id' => $t->rekening_id,
                'status' => $t->status,
                'status_label' => transaction_status_label($t->status),
                'bukti' => $t->bukti ? route('transaksi.bukti', $t) : null,
                'bukti_gambar' => $t->bukti && in_array(strtolower(pathinfo($t->bukti, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
            ])->values(),
            'accountOptions' => Transaction::query()->whereNotNull('rekening_id')->where('status', 'Sukses')->distinct()->orderBy('rekening_id')->pluck('rekening_id'),
            'categoryOptions' => Transaction::query()->whereNotNull('kategori')->where('status', 'Sukses')->distinct()->orderBy('kategori')->pluck('kategori'),
            'projects' => Project::query()->where('status', 'aktif')->orderBy('nama_proyek')->get(),
        ]);
    }

    public function createTransaction(): View
    {
        return view('transaksi.create', [
            'projects' => Project::query()->where('status', 'aktif')->orderBy('nama_proyek')->get(),
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:masuk,keluar'],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'kategori' => ['required', 'in:operasional,proyek,gaji,pajak,pendapatan,bunga_bank,injeksi_modal,pinjaman'],
            'proyek_id' => ['nullable', 'integer', 'exists:projects,id'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'rekening_id' => ['nullable', 'string', 'max:100'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if ($request->hasFile('bukti')) {
            $data['bukti'] = $request->file('bukti')->store('bukti-transaksi', config('filesystems.receipts'));
        }

        $data['status'] = 'Sukses';
        Transaction::create($data);

        return redirect()->route('transaksi')->with('success', 'Transaksi berhasil disimpan.');
    }

    public function updateTransaction(Request $request, Transaction $transaction): RedirectResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:masuk,keluar'],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'kategori' => ['required', 'in:operasional,proyek,gaji,pajak,pendapatan,bunga_bank,injeksi_modal,pinjaman'],
            'proyek_id' => ['nullable', 'integer', 'exists:projects,id'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'rekening_id' => ['nullable', 'string', 'max:100'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if ($request->hasFile('bukti')) {
            if ($transaction->bukti) {
                Storage::disk(config('filesystems.receipts'))->delete($transaction->bukti);
            }
            $data['bukti'] = $request->file('bukti')->store('bukti-transaksi', config('filesystems.receipts'));
        }

        $transaction->update($data);

        return redirect()->route('transaksi')->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function transactionProof(Transaction $transaction): StreamedResponse
    {
        $disk = Storage::disk(config('filesystems.receipts'));

        abort_unless($transaction->bukti && $disk->exists($transaction->bukti), 404);

        return $disk->response($transaction->bukti, basename($transaction->bukti));
    }

    public function destroyTransactions(Request $request): RedirectResponse
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:transactions,id'],
        ]);

        $transactions = Transaction::query()->whereIn('id', $request->input('ids'))->get();

        // Hapus per-model (bukan mass delete) agar event soft delete + audit log tetap tercatat.
        // File bukti sengaja tidak dihapus agar transaksi masih bisa dipulihkan; file baru
        // dihapus saat force delete lewat hook di model Transaction.
        foreach ($transactions as $transaction) {
            $transaction->delete();
        }

        return redirect()->route('transaksi')->with('success', count($request->input('ids')).' transaksi berhasil dihapus.');
    }

    public function projects(): View
    {
        $projects = Project::query()
            ->withSum(['transactions as spent' => fn ($query) => $query->where('tipe', 'keluar')->where('status', 'Sukses')], 'nominal')
            ->latest()
            ->get();
        $totalBudget = $projects->sum('pagu_anggaran');
        $totalSpent = $projects->sum('spent');

        return view('proyek.index', [
            'projects' => $projects,
            'proyekData' => $projects->map(fn (Project $p) => [
                'id' => $p->id,
                'nama_proyek' => $p->nama_proyek,
                'kategori_proyek' => $p->kategori_proyek,
                'deskripsi' => $p->deskripsi,
                'pagu_anggaran' => $p->pagu_anggaran,
                'tanggal_mulai' => $p->tanggal_mulai?->format('Y-m-d'),
                'tanggal_selesai' => $p->tanggal_selesai?->format('Y-m-d'),
                'project_lead_id' => $p->project_lead_id,
                'departemen' => $p->departemen ?? [],
            ])->values(),
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'totalBudget' => $totalBudget,
            'totalSpent' => $totalSpent,
            'remainingBudget' => max(0, $totalBudget - $totalSpent),
            'persentaseRealisasi' => $totalBudget > 0 ? round(($totalSpent / $totalBudget) * 100, 1).'%' : '0%',
        ]);
    }

    public function reports(): View
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();
        $periodTransactions = Transaction::query()->whereBetween('tanggal', [$start, $end])->where('status', 'Sukses')->get();
        $maxFlow = max(1, $periodTransactions->groupBy(fn ($transaction) => $transaction->tanggal->format('Y-m-d'))->map(fn ($items) => abs($items->sum(fn ($item) => $item->tipe === 'masuk' ? $item->nominal : -$item->nominal)))->max() ?: 1);
        $flux = $periodTransactions->groupBy(fn ($transaction) => $transaction->tanggal->format('Y-m-d'))->sortKeys()->map(function ($items, $date) use ($maxFlow) {
            $value = $items->sum(fn ($item) => $item->tipe === 'masuk' ? $item->nominal : -$item->nominal);

            return ['label' => Carbon::parse($date)->translatedFormat('d M'), 'value' => $value, 'height' => round((abs($value) / $maxFlow) * 100)];
        })->values();
        $totalOut = max(1, $periodTransactions->where('tipe', 'keluar')->sum('nominal'));
        $composition = $periodTransactions->where('tipe', 'keluar')->groupBy('kategori')->map(function ($items, $category) use ($totalOut) {
            $amount = $items->sum('nominal');

            return ['name' => $category, 'amount' => $amount, 'percent' => round(($amount / $totalOut) * 100, 1)];
        })->sortByDesc('amount')->values();
        $recap = $periodTransactions->groupBy('rekening_id')->map(function ($items, $account) {
            $income = $items->where('tipe', 'masuk')->sum('nominal');
            $expense = $items->where('tipe', 'keluar')->sum('nominal');

            return ['account' => $account ?: 'Tidak ditentukan', 'initial' => 0, 'income' => $income, 'expense' => $expense, 'final' => $income - $expense];
        })->values();

        return view('laporan.index', compact('start', 'end', 'flux', 'composition', 'recap'));
    }

    public function storeProject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_proyek' => ['required', 'string', 'max:255'],
            'kategori_proyek' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'pagu_anggaran' => ['required', 'integer', 'min:0'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'project_lead_id' => ['nullable', 'integer', 'exists:users,id'],
            'departemen' => ['nullable', 'array'],
            'departemen.*' => ['string', 'max:100'],
        ]);

        Project::create($data);

        return redirect()->route('proyek')->with('success', 'Proyek berhasil dibuat.');
    }

    public function updateProject(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'nama_proyek' => ['required', 'string', 'max:255'],
            'kategori_proyek' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'pagu_anggaran' => ['required', 'integer', 'min:0'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'project_lead_id' => ['nullable', 'integer', 'exists:users,id'],
            'departemen' => ['nullable', 'array'],
            'departemen.*' => ['string', 'max:100'],
        ]);

        $project->update($data);

        return redirect()->route('proyek')->with('success', 'Proyek berhasil diperbarui.');
    }

    public function destroyProjects(Request $request): RedirectResponse
    {
        $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:projects,id'],
        ]);

        Project::query()->whereIn('id', $request->input('ids'))->delete();

        return redirect()->route('proyek')->with('success', count($request->input('ids')).' proyek berhasil dihapus.');
    }

    public function settings(): View
    {
        return view('settings', ['settings' => Setting::query()->firstOrCreate([])]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bahasa' => ['required', 'in:id,en'],
            'mata_uang' => ['required', 'in:idr,usd'],
            'format_tanggal' => ['required', 'in:dd/mm/yyyy,yyyy-mm-dd'],
            'mode_tampilan' => ['required', 'in:light,dark'],
            'notif_email' => ['nullable', 'boolean'],
            'notif_sistem' => ['nullable', 'boolean'],
        ]);

        $data['notif_email'] = $request->boolean('notif_email');
        $data['notif_sistem'] = $request->boolean('notif_sistem');
        Setting::query()->firstOrCreate([])->update($data);
        Cache::forget('app_settings');

        return redirect()->route('settings')->with('success', 'Preferensi berhasil disimpan.');
    }

    public function profile(): View
    {
        $user = Auth::user();
        $loginHistory = LoginActivity::query()->where('user_id', $user->id)->latest('logged_in_at')->limit(10)->get();

        return view('profile', ['account' => $user, 'user' => $user, 'loginHistory' => $loginHistory]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($request->boolean('reset_foto')) {
            if ($user->foto && str_starts_with($user->foto, 'foto-profil/') && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }

            $user->update(['foto' => 'no-profile.jpg']);

            return redirect()->route('profile')->with('success', 'Foto profil dikembalikan ke foto default.');
        }

        if ($request->hasFile('foto_profil')) {
            $request->validate([
                'foto_profil' => ['required', 'image', 'max:5120'],
            ]);

            if ($user->foto && Storage::disk('public')->exists($user->foto)) {
                Storage::disk('public')->delete($user->foto);
            }

            $path = $request->file('foto_profil')->store('foto-profil', 'public');
            $user->update(['foto' => $path]);

            return redirect()->route('profile')->with('success', 'Foto profil berhasil diperbarui.');
        }

        if ($request->filled('current_password')) {
            $request->validate([
                'current_password' => ['required', 'current_password'],
                'new_password' => ['required', 'string', 'min:8', 'confirmed'],
            ]);

            $user->update(['password' => Hash::make($request->string('new_password')->toString())]);

            return redirect()->route('profile')->with('success', 'Kata sandi berhasil diperbarui.');
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'nip' => ['nullable', 'string', 'max:100'],
            'departemen' => ['nullable', 'string', 'max:150'],
        ]);

        $user->update($data);

        return redirect()->route('profile')->with('success', 'Profil berhasil diperbarui.');
    }

    public function search(Request $request): View
    {
        $query = trim($request->input('q', ''));

        $transactions = collect();
        $projects = collect();

        if ($query !== '') {
            // Escape LIKE wildcards so user-provided % and _ characters are treated literally.
            $term = '%'.addcslashes($query, '%_\\').'%';

            $transactions = Transaction::query()
                ->where(function ($builder) use ($term) {
                    $builder->where('deskripsi', 'like', $term)
                        ->orWhere('kategori', 'like', $term)
                        ->orWhere('rekening_id', 'like', $term);
                })
                ->latest('tanggal')
                ->paginate(15, ['*'], 'transaksi_page')
                ->withQueryString();

            $projects = Project::query()
                ->where(function ($builder) use ($term) {
                    $builder->where('nama_proyek', 'like', $term)
                        ->orWhere('kategori_proyek', 'like', $term)
                        ->orWhere('deskripsi', 'like', $term);
                })
                ->latest()
                ->paginate(12, ['*'], 'proyek_page')
                ->withQueryString();
        }

        return view('search', compact('query', 'transactions', 'projects'));
    }

    public function exportExcel(): BinaryFileResponse
    {
        $asOf = global_filter_date();
        $start = $asOf->copy()->startOfMonth();
        $end = $asOf->copy()->endOfMonth();

        $filename = 'laporan-kas-'.$start->format('Y-m').'.xlsx';

        return Excel::download(new TransactionsExport($start, $end), $filename);
    }

    public function exportPdf(Request $request): View
    {
        $asOf = global_filter_date();
        $start = $asOf->copy()->startOfMonth();
        $end = $asOf->copy()->endOfMonth();

        $transactions = Transaction::query()->whereBetween('tanggal', [$start, $end])->where('status', 'Sukses')->latest('tanggal')->get();
        $totalMasuk = $transactions->where('tipe', 'masuk')->sum('nominal');
        $totalKeluar = $transactions->where('tipe', 'keluar')->sum('nominal');

        return view('laporan.pdf', compact('start', 'end', 'transactions', 'totalMasuk', 'totalKeluar'));
    }

    public function logout(Request $request): RedirectResponse
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
