<?php

namespace App\Http\Controllers;

use App\Exports\TransactionsExport;
use App\Models\LoginActivity;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasController extends Controller
{
    private const TRANSACTION_CATEGORY_OPTIONS = [
        'keluar' => ['operasional', 'proyek', 'gaji', 'pajak'],
        'masuk' => ['pendapatan', 'proyek', 'bunga_bank', 'injeksi_modal', 'pinjaman'],
    ];

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = Str::lower($credentials['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            return back()
                ->withErrors(['email' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik."])
                ->withInput($request->only('email'));
        }

        if (! auth()->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);

            return back()
                ->withErrors(['email' => 'Email atau kata sandi salah.'])
                ->withInput($request->only('email'));
        }

        RateLimiter::clear($throttleKey);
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

    public function showAuth(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth');
    }

    public function manageUsers(): View
    {
        $admins = User::role('admin')
            ->latest()
            ->get();

        return view('users', [
            'admins' => $admins,
        ]);
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                'regex:/^[^@\s]+@winner\.co\.id$/i',
                'unique:users,email',
            ],
        ], [
            'email.regex' => 'Email harus menggunakan domain @winner.co.id.',
            'email.unique' => 'Email tersebut sudah digunakan.',
        ]);

        $password = $this->generateAdminPassword();

        $admin = DB::transaction(function () use ($data, $password): User {
            $admin = User::create([
                'name' => $data['name'],
                'email' => strtolower($data['email']),
                'password' => Hash::make($password),
            ]);
            $admin->assignRole('admin');

            return $admin;
        });

        return redirect()->route('dashboard.manage')->with('account_created', [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => $password,
        ]);
    }

    public function resetAdminPassword(User $admin): RedirectResponse
    {
        abort_unless($admin->hasRole('admin'), 404);

        $password = $this->generateAdminPassword();
        $admin->update(['password' => Hash::make($password)]);

        return redirect()->route('dashboard.manage')->with('password_reset', [
            'name' => $admin->name,
            'email' => $admin->email,
            'password' => $password,
        ]);
    }

    public function destroyAdmin(Request $request, User $admin): RedirectResponse
    {
        abort_unless($admin->hasRole('admin'), 404);
        abort_if($admin->is($request->user()), 403);

        $admin->delete();

        return redirect()->route('dashboard.manage')->with('success', 'Akun admin berhasil dihapus.');
    }

    private function generateAdminPassword(): string
    {
        return str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT);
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
            ->withSum(['successfulExpenses as spent' => fn ($query) => $query->where('tanggal', '<=', $asOf)], 'nominal')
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
        $query = Transaction::query()
            ->with(['project', 'responsible', 'creator', 'editor', 'activities.causer'])
            ->where('tanggal', '<=', $asOf);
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
                'penanggung_jawab' => $t->responsible?->name,
                'created_by' => $t->creator?->name,
                'updated_by' => $t->editor?->name,
                'history' => $this->serializeTransactionHistory($t),
                'deskripsi' => $t->deskripsi,
                'rekening_id' => $t->rekening_id,
                'status' => $t->status,
                'status_label' => transaction_status_label($t->status),
                'bukti' => $t->bukti ? route('transaksi.bukti', $t) : null,
                'bukti_gambar' => $t->bukti && in_array(strtolower(pathinfo($t->bukti, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
            ])->values(),
            'accountOptions' => Transaction::query()->whereNotNull('rekening_id')->where('status', 'Sukses')->distinct()->orderBy('rekening_id')->pluck('rekening_id'),
            'categoryOptions' => Transaction::query()->whereNotNull('kategori')->where('status', 'Sukses')->distinct()->orderBy('kategori')->pluck('kategori'),
            'transactionCategoryOptions' => self::TRANSACTION_CATEGORY_OPTIONS,
            'projects' => Project::query()->where('status', 'aktif')->orderBy('nama_proyek')->get(),
        ]);
    }

    public function createTransaction(): View
    {
        return view('transaksi.create', [
            'projects' => Project::query()->where('status', 'aktif')->orderBy('nama_proyek')->get(),
            'transactionCategoryOptions' => self::TRANSACTION_CATEGORY_OPTIONS,
        ]);
    }

    public function storeTransaction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:masuk,keluar'],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'kategori' => $this->transactionCategoryRules($request),
            'proyek_id' => ['nullable', 'integer', 'exists:projects,id'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'rekening_id' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'in:Sukses,Pending,Gagal'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if ($request->hasFile('bukti')) {
            $data['bukti'] = $request->file('bukti')->store('bukti-transaksi', config('filesystems.receipts'));
        }

        $data['status'] = $data['status'] ?? 'Pending';

        if ($data['tipe'] === 'keluar' && $data['status'] === 'Sukses') {
            $available = $this->availableCompanyBalance();

            if ($data['nominal'] > $available) {
                return back()
                    ->withInput()
                    ->withErrors(['nominal' => 'Nominal pengeluaran melebihi saldo kas yang tersedia ('.format_currency($available).').']);
            }
        }

        $data['penanggung_jawab_id'] = $request->user()->id;
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;
        Transaction::create($data);

        return redirect()->route('transaksi')->with('success', 'Transaksi berhasil disimpan.');
    }

    public function updateTransaction(Request $request, Transaction $transaction): RedirectResponse
    {
        $data = $request->validate([
            'tipe' => ['required', 'in:masuk,keluar'],
            'nominal' => ['required', 'integer', 'min:1'],
            'tanggal' => ['required', 'date'],
            'kategori' => $this->transactionCategoryRules($request),
            'proyek_id' => ['nullable', 'integer', 'exists:projects,id'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'rekening_id' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'in:Sukses,Pending,Gagal'],
            'bukti' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        if ($request->hasFile('bukti')) {
            if ($transaction->bukti) {
                Storage::disk(config('filesystems.receipts'))->delete($transaction->bukti);
            }
            $data['bukti'] = $request->file('bukti')->store('bukti-transaksi', config('filesystems.receipts'));
        }

        $nextStatus = $data['status'] ?? $transaction->status;

        if ($data['tipe'] === 'keluar' && $nextStatus === 'Sukses') {
            $available = $this->availableCompanyBalance($transaction->id);

            if ($data['nominal'] > $available) {
                return back()
                    ->withInput()
                    ->withErrors(['nominal' => 'Nominal pengeluaran melebihi saldo kas yang tersedia ('.format_currency($available).').']);
            }
        }

        $data['updated_by'] = $request->user()->id;
        $transaction->update($data);

        return redirect()->route('transaksi')->with('success', 'Transaksi berhasil diperbarui.');
    }

    private function transactionCategoryRules(Request $request): array
    {
        $type = $request->input('tipe');
        $categories = is_string($type) ? (self::TRANSACTION_CATEGORY_OPTIONS[$type] ?? []) : [];

        return ['required', Rule::in($categories)];
    }

    private function serializeTransactionHistory(Transaction $transaction): array
    {
        $isEnglish = app()->getLocale() === 'en';
        $fieldLabels = [
            'tipe' => $isEnglish ? 'Transaction Type' : 'Tipe Transaksi',
            'nominal' => $isEnglish ? 'Amount' : 'Nominal',
            'tanggal' => $isEnglish ? 'Date' : 'Tanggal',
            'kategori' => $isEnglish ? 'Category' : 'Kategori',
            'proyek_id' => $isEnglish ? 'Project' : 'Proyek',
            'deskripsi' => $isEnglish ? 'Description' : 'Deskripsi',
            'rekening_id' => $isEnglish ? 'Account' : 'Rekening',
            'status' => 'Status',
            'bukti' => $isEnglish ? 'Proof' : 'Bukti',
        ];

        return $transaction->activities
            ->where('event', 'updated')
            ->filter(fn ($activity): bool => $activity instanceof Activity)
            ->sortByDesc('created_at')
            ->take(10)
            ->map(function (Activity $activity) use ($fieldLabels): array {
                $changes = $activity->changes();
                $attributes = collect($changes->get('attributes', []));
                $old = collect($changes->get('old', []));

                $changedFields = $attributes->map(function ($newValue, string $field) use ($fieldLabels, $old): ?array {
                    if (! isset($fieldLabels[$field])) {
                        return null;
                    }

                    return [
                        'field' => $field,
                        'field_label' => $fieldLabels[$field],
                        'old_value' => $this->formatTransactionHistoryValue($field, $old->get($field)),
                        'new_value' => $this->formatTransactionHistoryValue($field, $newValue),
                    ];
                })->filter()->values()->all();

                $causer = $activity->causer;

                return [
                    'causer_name' => $causer instanceof User ? $causer->name : '-',
                    'changed_at' => $activity->created_at?->translatedFormat('d M Y H:i') ?? '-',
                    'changes' => $changedFields,
                ];
            })
            ->filter(fn (array $item): bool => $item['changes'] !== [])
            ->values()
            ->all();
    }

    private function formatTransactionHistoryValue(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return match ($field) {
            'nominal' => format_currency((int) $value),
            'tanggal' => Carbon::parse($value)->translatedFormat('d M Y'),
            'proyek_id' => ($project = Project::query()->find($value)) !== null ? $project->nama_proyek : '-',
            'status' => transaction_status_label((string) $value),
            'tipe' => app()->getLocale() === 'en'
                ? ($value === 'masuk' ? 'Cash Inflow' : 'Cash Outflow')
                : ($value === 'masuk' ? 'Kas Masuk' : 'Kas Keluar'),
            'bukti' => app()->getLocale() === 'en' ? 'Proof updated' : 'Bukti diperbarui',
            'rekening_id' => strtoupper((string) $value),
            default => ucfirst((string) $value),
        };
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

        // Delete each model so soft-delete events and audit logs are recorded.
        // Keep receipt files available for restoration; the Transaction model removes them on force delete.
        foreach ($transactions as $transaction) {
            $transaction->delete();
        }

        return redirect()->route('transaksi')->with('success', count($request->input('ids')).' transaksi berhasil dihapus.');
    }

    public function projects(): View
    {
        $projects = Project::query()
            ->withSum(['successfulExpenses as spent'], 'nominal')
            ->with([
                'projectLead:id,name',
                'transactions' => fn ($query) => $query
                    ->select(['id', 'proyek_id', 'tanggal', 'tipe', 'nominal', 'kategori', 'status'])
                    ->latest('tanggal')
                    ->latest('id'),
            ])
            ->latest()
            ->get();
        $totalBudget = $projects->sum('pagu_anggaran');
        $totalSpent = $projects->sum('spent');
        $projectData = $projects->map(function (Project $project): array {
            return [
                'id' => $project->id,
                'nama_proyek' => $project->nama_proyek,
                'kategori_proyek' => $project->kategori_proyek,
                'deskripsi' => $project->deskripsi,
                'pagu_anggaran' => $project->pagu_anggaran,
                'tanggal_mulai' => $project->tanggal_mulai?->format('Y-m-d'),
                'tanggal_selesai' => $project->tanggal_selesai?->format('Y-m-d'),
                'tanggal_mulai_display' => $project->tanggal_mulai?->format('j/n/Y'),
                'tanggal_selesai_display' => $project->tanggal_selesai?->format('j/n/Y'),
                'project_lead_id' => $project->project_lead_id,
                'project_lead' => $project->projectLead?->name,
                'departemen' => $project->departemen ?? [],
                'budget_display' => format_currency($project->pagu_anggaran),
                'spent_display' => format_currency($project->spent),
                'spent' => $project->spent,
                'remaining_budget' => $project->remaining_budget,
                'remaining_budget_display' => format_currency($project->remaining_budget),
                'progress' => $project->progress,
                'raw_progress' => $project->raw_progress,
                'is_over_budget' => $project->is_over_budget,
                'transactions' => $project->transactions->map(fn (Transaction $transaction) => [
                    'id' => $transaction->id,
                    'tanggal' => $transaction->tanggal->format('Y-m-d'),
                    'tanggal_display' => $transaction->tanggal->format('j/n/Y'),
                    'tipe' => $transaction->tipe,
                    'nominal' => $transaction->nominal,
                    'nominal_display' => format_currency($transaction->nominal),
                    'kategori' => $transaction->kategori,
                    'status' => $transaction->status,
                ])->values(),
            ];
        })->values();
        $totalProgress = $totalBudget > 0 ? round(($totalSpent / $totalBudget) * 100, 1) : 0.0;

        return view('proyek.index', [
            'projects' => $projects,
            'proyekData' => $projectData,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'totalBudget' => $totalBudget,
            'totalSpent' => $totalSpent,
            'remainingBudget' => max(0, $totalBudget - $totalSpent),
            'persentaseRealisasi' => $totalProgress.'%',
            'isOverBudget' => $totalSpent > $totalBudget,
        ]);
    }

    public function reports(Request $request): View
    {
        ['period' => $period, 'start' => $start, 'end' => $end] = $this->resolveReportPeriod($request);
        $search = trim((string) $request->input('q', ''));

        $periodTransactions = $this->applyReportSearch(
            Transaction::query()->whereBetween('tanggal', [$start, $end])->where('status', 'Sukses'),
            $search,
        )->get();
        $reportTransactions = $periodTransactions
            ->sortByDesc(fn (Transaction $transaction): int => $transaction->created_at?->getTimestamp() ?? 0)
            ->values();
        $dailyComparison = $period === 'daily'
            ? [
                'income' => $periodTransactions->where('tipe', 'masuk')->sum('nominal'),
                'expense' => $periodTransactions->where('tipe', 'keluar')->sum('nominal'),
            ]
            : null;
        $priorBalances = Transaction::query()
            ->where('tanggal', '<', $start)
            ->where('status', 'Sukses')
            ->get()
            ->groupBy('rekening_id')
            ->map(function ($items): int {
                $in = (int) $items->where('tipe', 'masuk')->sum('nominal');
                $out = (int) $items->where('tipe', 'keluar')->sum('nominal');

                return $in - $out;
            });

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

        $periodGrouped = $periodTransactions->groupBy('rekening_id');
        $allAccounts = $periodGrouped->keys()->merge($priorBalances->keys())->unique();
        $recap = $allAccounts->map(function ($account) use ($periodGrouped, $priorBalances) {
            $items = $periodGrouped->get($account, collect());
            $initial = (int) $priorBalances->get($account, 0);
            $income = (int) $items->where('tipe', 'masuk')->sum('nominal');
            $expense = (int) $items->where('tipe', 'keluar')->sum('nominal');

            return [
                'account' => $account ?: 'Tidak ditentukan',
                'initial' => $initial,
                'income' => $income,
                'expense' => $expense,
                'final' => $initial + $income - $expense,
            ];
        })->values();

        $exportPeriodParams = ['date' => global_filter_date()->toDateString(), 'period' => $period];
        if ($period === 'custom') {
            $exportPeriodParams['start'] = $start->toDateString();
            $exportPeriodParams['end'] = $end->toDateString();
        }
        if ($search !== '') {
            $exportPeriodParams['q'] = $search;
        }

        return view('laporan.index', compact(
            'period',
            'start',
            'end',
            'flux',
            'composition',
            'recap',
            'reportTransactions',
            'dailyComparison',
            'exportPeriodParams',
            'search',
        ));
    }

    /**
     * @return array{period: string, start: Carbon, end: Carbon}
     */
    private function resolveReportPeriod(Request $request): array
    {
        $asOf = global_filter_date();
        $startParam = $request->query('start_date');
        $endParam = $request->query('end_date');

        if (is_string($startParam) && is_string($endParam) && $startParam !== '' && $endParam !== '') {
            $parsedStart = Carbon::createFromFormat('Y-m-d', $startParam);
            $parsedEnd = Carbon::createFromFormat('Y-m-d', $endParam);

            if (
                $parsedStart !== null && $parsedStart->format('Y-m-d') === $startParam
                && $parsedEnd !== null && $parsedEnd->format('Y-m-d') === $endParam
                && $parsedEnd->greaterThanOrEqualTo($parsedStart)
            ) {
                return [
                    'period' => 'custom',
                    'start' => $parsedStart->startOfDay(),
                    'end' => $parsedEnd->endOfDay(),
                ];
            }
        }

        $period = $request->query('period');
        if (! is_string($period) || ! in_array($period, ['daily', 'weekly', 'monthly'], true)) {
            $period = 'monthly';
        }

        [$start, $end] = match ($period) {
            'daily' => [$asOf->copy()->startOfDay(), $asOf->copy()->endOfDay()],
            'weekly' => [$asOf->copy()->startOfWeek(), $asOf->copy()->endOfWeek()],
            default => [$asOf->copy()->startOfMonth(), $asOf->copy()->endOfMonth()],
        };

        return compact('period', 'start', 'end');
    }

    private function applyReportSearch(Builder $query, string $search): Builder
    {
        if ($search === '') {
            return $query;
        }

        $term = '%'.addcslashes($search, '%_\\').'%';

        return $query->where(function (Builder $builder) use ($term): void {
            $builder->where('deskripsi', 'like', $term)
                ->orWhere('kategori', 'like', $term)
                ->orWhere('rekening_id', 'like', $term)
                ->orWhere('tipe', 'like', $term)
                ->orWhereHas('project', fn (Builder $projectQuery) => $projectQuery->where('nama_proyek', 'like', $term));
        });
    }

    public function storeProject(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_proyek' => ['required', 'string', 'max:255'],
            'kategori_proyek' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'pagu_anggaran' => ['required', 'integer', 'min:0'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'project_lead_id' => ['nullable', 'integer', 'exists:users,id'],
            'departemen' => ['nullable', 'array'],
            'departemen.*' => ['string', 'max:100'],
        ], $this->projectValidationMessages());

        Project::create($data);

        return redirect()->route('proyek')->with(
            'success',
            (get_app_settings()->bahasa ?? 'id') === 'en' ? 'Project created successfully.' : 'Proyek berhasil dibuat.'
        );
    }

    public function updateProject(Request $request, Project $project): RedirectResponse
    {
        $data = $request->validate([
            'nama_proyek' => ['required', 'string', 'max:255'],
            'kategori_proyek' => ['required', 'string', 'max:100'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'pagu_anggaran' => ['required', 'integer', 'min:0'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'project_lead_id' => ['nullable', 'integer', 'exists:users,id'],
            'departemen' => ['nullable', 'array'],
            'departemen.*' => ['string', 'max:100'],
        ], $this->projectValidationMessages());

        $project->update($data);

        return redirect()->route('proyek')->with(
            'success',
            (get_app_settings()->bahasa ?? 'id') === 'en' ? 'Project updated successfully.' : 'Proyek berhasil diperbarui.'
        );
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

    /**
     * @return array<string, string>
     */
    private function projectValidationMessages(): array
    {
        if ((get_app_settings()->bahasa ?? 'id') === 'en') {
            return [
                'nama_proyek.required' => 'The project name is required.',
                'nama_proyek.string' => 'The project name must be text.',
                'nama_proyek.max' => 'The project name may not exceed :max characters.',
                'kategori_proyek.required' => 'Please select a project category.',
                'kategori_proyek.string' => 'The project category must be text.',
                'kategori_proyek.max' => 'The project category may not exceed :max characters.',
                'deskripsi.string' => 'The project description must be text.',
                'deskripsi.max' => 'The project description may not exceed :max characters.',
                'pagu_anggaran.required' => 'The project budget is required.',
                'pagu_anggaran.integer' => 'The project budget must be a whole number.',
                'pagu_anggaran.min' => 'The project budget must be at least :min.',
                'tanggal_mulai.date_format' => 'The start date must use the YYYY-MM-DD format.',
                'tanggal_selesai.date_format' => 'The end date must use the YYYY-MM-DD format.',
                'tanggal_selesai.after_or_equal' => 'The end date must be on or after the start date.',
                'project_lead_id.integer' => 'The selected project lead is invalid.',
                'project_lead_id.exists' => 'The selected project lead is invalid.',
                'departemen.array' => 'Departments must be provided as a list.',
                'departemen.*.string' => 'Each department must be text.',
                'departemen.*.max' => 'Each department may not exceed :max characters.',
            ];
        }

        return [
            'nama_proyek.required' => 'Nama proyek wajib diisi.',
            'nama_proyek.string' => 'Nama proyek harus berupa teks.',
            'nama_proyek.max' => 'Nama proyek maksimal :max karakter.',
            'kategori_proyek.required' => 'Kategori proyek wajib dipilih.',
            'kategori_proyek.string' => 'Kategori proyek harus berupa teks.',
            'kategori_proyek.max' => 'Kategori proyek maksimal :max karakter.',
            'deskripsi.string' => 'Deskripsi proyek harus berupa teks.',
            'deskripsi.max' => 'Deskripsi proyek maksimal :max karakter.',
            'pagu_anggaran.required' => 'Pagu anggaran wajib diisi.',
            'pagu_anggaran.integer' => 'Pagu anggaran harus berupa bilangan bulat.',
            'pagu_anggaran.min' => 'Pagu anggaran minimal :min.',
            'tanggal_mulai.date_format' => 'Tanggal mulai harus menggunakan format YYYY-MM-DD.',
            'tanggal_selesai.date_format' => 'Tanggal selesai harus menggunakan format YYYY-MM-DD.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'project_lead_id.integer' => 'Penanggung jawab yang dipilih tidak valid.',
            'project_lead_id.exists' => 'Penanggung jawab yang dipilih tidak ditemukan.',
            'departemen.array' => 'Departemen harus dikirim dalam bentuk daftar.',
            'departemen.*.string' => 'Setiap departemen harus berupa teks.',
            'departemen.*.max' => 'Setiap departemen maksimal :max karakter.',
        ];
    }

    public function settings(): View
    {
        return view('settings', [
            'settings' => Setting::query()->firstOrCreate(['user_id' => Auth::id()]),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'bahasa' => ['required', 'in:id,en'],
            'mode_tampilan' => ['required', 'in:light,dark'],
            'notif_email' => ['nullable', 'boolean'],
            'notif_sistem' => ['nullable', 'boolean'],
        ]);

        $data['notif_email'] = $request->boolean('notif_email');
        $data['notif_sistem'] = $request->boolean('notif_sistem');

        Setting::query()->updateOrCreate(
            ['user_id' => $request->user()->id],
            $data
        );

        Cache::forget("app_settings_{$request->user()->id}");

        $message = $data['bahasa'] === 'en'
            ? 'Preferences saved successfully.'
            : 'Preferensi berhasil disimpan.';

        return redirect()->route('settings')->with('success', $message);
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

$bahasa = Cache::rememberForever(
    "app_settings_{$user->id}",
    fn () => Setting::query()->where('user_id', $user->id)->first()
)?->bahasa ?? 'id';

$isEn = $bahasa === 'en';

// 1. Reset Foto Profil
if ($request->boolean('reset_foto')) {
    if ($user->foto && str_starts_with($user->foto, 'foto-profil/') && Storage::disk('public')->exists($user->foto)) {
        Storage::disk('public')->delete($user->foto);
    }

    $user->update(['foto' => 'no-profile.jpg']);

    return redirect()->route('profile')->with(
        'success',
        $isEn ? 'Profile photo has been reset to default.' : 'Foto profil dikembalikan ke foto default.'
    );
}

// 2. Upload Foto Profil Baru
if ($request->hasFile('foto_profil')) {
    $request->validate([
        'foto_profil' => ['required', 'image', 'max:5120'],
    ]);

    if ($user->foto && str_starts_with($user->foto, 'foto-profil/') && Storage::disk('public')->exists($user->foto)) {
        Storage::disk('public')->delete($user->foto);
    }

    $path = $request->file('foto_profil')->store('foto-profil', 'public');
    $user->update(['foto' => $path]);

    return redirect()->route('profile')->with(
        'success',
        $isEn ? 'Profile photo updated successfully.' : 'Foto profil berhasil diperbarui.'
    );
}

// 3. Ubah Password
if ($request->filled('current_password') || $request->filled('new_password')) {
    $request->validate([
        'current_password' => ['required', 'current_password'],
        'new_password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $user->update([
        'password' => Hash::make($request->string('new_password')->toString()),
    ]);

    return redirect()->route('profile')->with(
        'success',
        $isEn ? 'Password updated successfully.' : 'Kata sandi berhasil diperbarui.'
    );
}

// 4. Update Data Profil
$data = $request->validate([
    'email' => [
        'required',
        'email',
        'max:255',
        'regex:/^[^@\s]+@winner\.co\.id$/i',
        Rule::unique('users', 'email')->ignore($user->id),
    ],
    'telepon' => ['nullable', 'string', 'max:50'],
    'nip' => ['nullable', 'string', 'max:100'],
    'departemen' => ['nullable', 'string', 'max:150'],
], [
    'email.regex' => $isEn
        ? 'Email must use the @winner.co.id domain.'
        : 'Email harus menggunakan domain @winner.co.id.',
    'email.unique' => $isEn
        ? 'This email is already in use.'
        : 'Email tersebut sudah digunakan.',
]);

$data['email'] = strtolower($data['email']);
$user->update($data);

return redirect()->route('profile')->with(
    'success',
    $isEn ? 'Profile updated successfully.' : 'Profil berhasil diperbarui.'
);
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

    public function exportExcel(Request $request): BinaryFileResponse
    {
        ['start' => $start, 'end' => $end] = $this->resolveReportPeriod($request);
        $search = trim((string) $request->input('q', ''));

        $filename = 'laporan-kas-'.$start->format('Y-m-d').'_sd_'.$end->format('Y-m-d').'.xlsx';

        return Excel::download(new TransactionsExport($start, $end, $search), $filename);
    }

    public function exportPdf(Request $request): View
    {
        ['start' => $start, 'end' => $end] = $this->resolveReportPeriod($request);
        $search = trim((string) $request->input('q', ''));

        $transactions = $this->applyReportSearch(
            Transaction::query()
                ->with('responsible')
                ->whereBetween('tanggal', [$start, $end])
                ->where('status', 'Sukses'),
            $search,
        )
            ->latest('tanggal')
            ->get();
        $totalMasuk = $transactions->where('tipe', 'masuk')->sum('nominal');
        $totalKeluar = $transactions->where('tipe', 'keluar')->sum('nominal');

        return view('laporan.pdf', compact('start', 'end', 'transactions', 'totalMasuk', 'totalKeluar'));
    }

    private function availableCompanyBalance(?int $excludeTransactionId = null): int
    {
        $query = Transaction::query()->where('status', 'Sukses');

        if ($excludeTransactionId !== null) {
            $query->where('id', '!=', $excludeTransactionId);
        }

        $income = (int) (clone $query)->where('tipe', 'masuk')->sum('nominal');
        $expense = (int) (clone $query)->where('tipe', 'keluar')->sum('nominal');

        return $income - $expense;
    }

    public function auditLog(): View
    {
        $pemasukan = (int) Transaction::query()->where('status', 'Sukses')->where('tipe', 'masuk')->sum('nominal');
        $pengeluaran = (int) Transaction::query()->where('status', 'Sukses')->where('tipe', 'keluar')->sum('nominal');
        $saldoKonsolidasi = $pemasukan - $pengeluaran;

        $negativeAccounts = Transaction::query()
            ->select('rekening_id', DB::raw("SUM(CASE WHEN tipe = 'masuk' AND status = 'Sukses' THEN nominal ELSE 0 END) - SUM(CASE WHEN tipe = 'keluar' AND status = 'Sukses' THEN nominal ELSE 0 END) AS saldo"))
            ->where('status', 'Sukses')
            ->whereNotNull('rekening_id')
            ->groupBy('rekening_id')
            ->havingRaw("SUM(CASE WHEN tipe = 'masuk' AND status = 'Sukses' THEN nominal ELSE 0 END) - SUM(CASE WHEN tipe = 'keluar' AND status = 'Sukses' THEN nominal ELSE 0 END) < 0")
            ->get();

        $activities = Activity::query()
            ->with('causer')
            ->where('log_name', 'transaksi')
            ->latest()
            ->paginate(20);

        $trashedTransactions = Transaction::onlyTrashed()
            ->with(['responsible', 'creator', 'editor'])
            ->latest('deleted_at')
            ->get();

        return view('audit', compact(
            'saldoKonsolidasi',
            'pemasukan',
            'pengeluaran',
            'negativeAccounts',
            'activities',
            'trashedTransactions'
        ));
    }

    public function restoreTransaction(int $transaction): RedirectResponse
    {
        $trashed = Transaction::onlyTrashed()->findOrFail($transaction);
        $trashed->restore();

        return redirect()->route('dashboard.audit')->with('success', 'Transaksi #'.$trashed->id.' berhasil dipulihkan.');
    }

    public function logout(Request $request): RedirectResponse
    {
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
