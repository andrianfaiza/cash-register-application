<?php

namespace Tests\Feature;

use App\Exports\TransactionsExport;
use App\Models\LoginActivity;
use App\Models\Project;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class KasTest extends TestCase
{
    use RefreshDatabase;

    private function createAdminUser(): User
    {
        Role::findOrCreate('admin', 'web');
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function createSuperadminUser(): User
    {
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('superadmin', 'web');
        $user = User::factory()->create();
        $user->assignRole('superadmin');

        return $user;
    }

    public function test_unauthenticated_user_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_dashboard(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Dashboard');
    }

    public function test_admin_can_create_an_account_with_winner_domain_and_generated_password(): void
    {
        $admin = $this->createSuperadminUser();

        $response = $this->actingAs($admin)->post('/dashboard/manage', [
            'name' => 'Finance Baru',
            'email' => 'finance.baru@winner.co.id',
        ]);

        $response->assertRedirect('/dashboard/manage');
        $response->assertSessionHas('account_created', function (array $account): bool {
            return $account['email'] === 'finance.baru@winner.co.id'
                && preg_match('/^\d{8}$/', $account['password']) === 1;
        });

        $created = User::where('email', 'finance.baru@winner.co.id')->firstOrFail();
        $this->assertTrue($created->hasRole('admin'));
        $this->assertTrue(Hash::check(session('account_created.password'), $created->password));
    }

    public function test_account_creation_rejects_email_outside_winner_domain(): void
    {
        $admin = $this->createSuperadminUser();

        $response = $this->actingAs($admin)->from('/dashboard/manage')->post('/dashboard/manage', [
            'name' => 'Finance Baru',
            'email' => 'finance.baru@example.com',
        ]);

        $response->assertRedirect('/dashboard/manage')
            ->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'finance.baru@example.com']);
    }

    public function test_admin_can_reset_an_account_password(): void
    {
        $admin = $this->createSuperadminUser();
        $account = User::factory()->create(['email' => 'reset@winner.co.id']);
        $account->assignRole('admin');

        $response = $this->actingAs($admin)->patch("/dashboard/manage/{$account->id}/password");

        $response->assertRedirect('/dashboard/manage');
        $response->assertSessionHas('password_reset', function (array $accountData): bool {
            return preg_match('/^\d{8}$/', $accountData['password']) === 1;
        });
        $this->assertTrue(Hash::check(session('password_reset.password'), $account->fresh()->password));
    }

    public function test_admin_can_delete_another_admin_account(): void
    {
        $admin = $this->createSuperadminUser();
        $account = User::factory()->create(['email' => 'delete@winner.co.id']);
        $account->assignRole('admin');

        $this->actingAs($admin)->delete("/dashboard/manage/{$account->id}")
            ->assertRedirect('/dashboard/manage');

        $this->assertDatabaseMissing('users', ['id' => $account->id]);
    }

    public function test_transaction_tracks_responsible_creator_editor_and_edit_history(): void
    {
        $creator = $this->createAdminUser();
        $editor = $this->createAdminUser();

        Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 500000,
            'tanggal' => '2026-12-09',
            'kategori' => 'pendapatan',
            'deskripsi' => 'Saldo awal kas',
            'rekening_id' => 'kas-besar',
            'status' => 'Sukses',
        ]);

        $this->actingAs($creator)->post('/transaksi', [
            'tipe' => 'keluar',
            'nominal' => 125000,
            'tanggal' => '2026-12-10',
            'kategori' => 'operasional',
            'deskripsi' => 'Pembelian awal',
            'rekening_id' => 'kas-besar',
        ])->assertRedirect('/transaksi');

        $transaction = Transaction::where('deskripsi', 'Pembelian awal')->firstOrFail();
        $this->assertSame($creator->id, $transaction->penanggung_jawab_id);
        $this->assertSame($creator->id, $transaction->created_by);
        $this->assertSame($creator->id, $transaction->updated_by);

        $this->actingAs($editor)->put("/transaksi/{$transaction->id}", [
            'tipe' => 'keluar',
            'nominal' => 175000,
            'tanggal' => '2026-12-10',
            'kategori' => 'operasional',
            'deskripsi' => 'Pembelian revisi',
            'rekening_id' => 'kas-besar',
            'status' => 'Sukses',
        ])->assertRedirect('/transaksi');

        $transaction->refresh();
        $this->assertSame($creator->id, $transaction->penanggung_jawab_id);
        $this->assertSame($editor->id, $transaction->updated_by);

        $response = $this->actingAs($editor)->get('/transaksi');
        $payload = collect($response->viewData('transaksiData'))->firstWhere('id', $transaction->id);

        $this->assertSame($creator->name, $payload['penanggung_jawab']);
        $this->assertSame($creator->name, $payload['created_by']);
        $this->assertSame($editor->name, $payload['updated_by']);
        $changedFields = array_column($payload['history'][0]['changes'], 'field');
        $this->assertContains('nominal', $changedFields);
        $this->assertContains('deskripsi', $changedFields);
    }

    public function test_pdf_report_shows_responsible_for_successful_transactions(): void
    {
        $admin = $this->createAdminUser();
        $transaction = Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 500000,
            'tanggal' => now()->format('Y-m-d'),
            'kategori' => 'pendapatan',
            'deskripsi' => 'Setoran laporan',
            'status' => 'Sukses',
            'penanggung_jawab_id' => $admin->id,
            'created_by' => $admin->id,
            'updated_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get('/laporan/export-pdf')
            ->assertOk()
            ->assertSee($admin->name)
            ->assertSee('Penanggung Jawab');

        $this->assertNotNull($transaction->responsible);
    }

    public function test_excel_report_export_succeeds_with_responsible_column(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)->get('/laporan/export-excel')
            ->assertOk()
            ->assertDownload('laporan-kas-'.now()->startOfMonth()->format('Y-m-d').'_sd_'.now()->endOfMonth()->format('Y-m-d').'.xlsx');
    }

    public function test_user_can_create_and_manage_transactions(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->post('/transaksi', [
            'tipe' => 'masuk',
            'nominal' => 500000,
            'tanggal' => '2026-09-22',
            'kategori' => 'pendapatan',
            'deskripsi' => 'Setoran Awal Kas',
            'rekening_id' => 'kas-besar',
            'verifikasi_langsung' => 1,
        ]);

        $response->assertRedirect('/transaksi');
        $this->assertDatabaseHas('transactions', [
            'nominal' => 500000,
            'deskripsi' => 'Setoran Awal Kas',
            'status' => 'Pending',
        ]);
    }

    public function test_transaction_status_can_be_saved_and_updated(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)->post('/transaksi', [
            'tipe' => 'masuk',
            'nominal' => 750000,
            'tanggal' => '2026-09-23',
            'kategori' => 'pendapatan',
            'deskripsi' => 'Setoran Status Gagal',
            'rekening_id' => 'kas-besar',
            'status' => 'Gagal',
        ])->assertRedirect('/transaksi');

        $transaction = Transaction::query()->where('deskripsi', 'Setoran Status Gagal')->firstOrFail();
        $this->assertSame('Gagal', $transaction->status);

        $this->actingAs($user)->put("/transaksi/{$transaction->id}", [
            'tipe' => 'masuk',
            'nominal' => 750000,
            'tanggal' => '2026-09-23',
            'kategori' => 'pendapatan',
            'deskripsi' => 'Setoran Status Gagal',
            'rekening_id' => 'kas-besar',
            'status' => 'Sukses',
        ])->assertRedirect('/transaksi');

        $this->assertSame('Sukses', $transaction->fresh()->status);
    }

    public function test_transaction_status_must_be_a_known_value(): void
    {
        $user = $this->createAdminUser();

        $this->actingAs($user)->post('/transaksi', [
            'tipe' => 'masuk',
            'nominal' => 50000,
            'tanggal' => '2026-09-23',
            'kategori' => 'pendapatan',
            'status' => 'Tidak Dikenal',
        ])->assertSessionHasErrors('status');
    }

    public function test_transaction_status_labels_follow_active_language(): void
    {
        $settings = Setting::query()->create(['bahasa' => 'en']);
        Cache::forget('app_settings');
        View::share('appSettings', $settings);
        app()->setLocale('en');

        $user = $this->createAdminUser();
        Transaction::create([
            'tipe' => 'keluar',
            'nominal' => 125000,
            'tanggal' => '2026-09-23',
            'kategori' => 'operasional',
            'deskripsi' => 'Status Label Test',
            'status' => 'Gagal',
            'verifikasi_langsung' => 1,
        ]);

        $response = $this->actingAs($user)->get('/transaksi');

        $response->assertSee('Failed');
        $response->assertSee('name="status"', false);
    }

    public function test_user_can_create_and_manage_projects(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->post('/proyek', [
            'nama_proyek' => 'Proyek Gedung Baru',
            'kategori_proyek' => 'renovasi',
            'pagu_anggaran' => 100000000,
            'deskripsi' => 'Renovasi gedung utama',
        ]);

        $response->assertRedirect('/proyek');
        $this->assertDatabaseHas('projects', [
            'nama_proyek' => 'Proyek Gedung Baru',
        ]);
    }

    public function test_project_creation_rejects_invalid_budget_and_schedule(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->from('/proyek')->post('/proyek', [
            'nama_proyek' => 'Proyek Tidak Valid',
            'kategori_proyek' => 'renovasi',
            'pagu_anggaran' => -1,
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-09',
        ]);

        $response->assertRedirect('/proyek')
            ->assertSessionHasErrors(['pagu_anggaran', 'tanggal_selesai']);

        $this->get('/proyek')
            ->assertOk()
            ->assertSee('data-open-on-errors="true"', false)
            ->assertSee('Periksa kembali data berikut:')
            ->assertSee('Pagu anggaran minimal 0.')
            ->assertSee('value="-1"', false);
        $this->assertDatabaseMissing('projects', [
            'nama_proyek' => 'Proyek Tidak Valid',
        ]);
    }

    public function test_projects_page_renders_add_project_modal(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->get('/proyek');

        $response->assertOk();
        $response->assertSee('id="proyekModal"', false);
        $response->assertSee('name="nama_proyek"', false);
        $response->assertSee('IDENTITAS PROYEK');
        $response->assertSee('ANGGARAN &amp; JADWAL', false);
    }

    public function test_project_detail_payload_includes_lead_budget_and_transactions(): void
    {
        $user = $this->createAdminUser();
        $lead = User::factory()->create(['name' => 'Project Lead']);
        $project = Project::create([
            'nama_proyek' => 'Project Details Test',
            'kategori_proyek' => 'renovasi',
            'pagu_anggaran' => 500000,
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-20',
            'project_lead_id' => $lead->id,
            'departemen' => ['Logistik', 'Operasional'],
        ]);
        Transaction::create([
            'tipe' => 'keluar',
            'nominal' => 125000,
            'tanggal' => '2026-09-12',
            'kategori' => 'operasional',
            'proyek_id' => $project->id,
            'status' => 'Sukses',
        ]);

        $response = $this->actingAs($user)->get('/proyek');
        $projectDetails = collect($response->viewData('proyekData'))->firstWhere('id', $project->id);
        $transactionDetails = $projectDetails['transactions']->first();

        $response->assertOk()->assertSee('id="proyekDetailModal"', false);
        $this->assertSame('Project Lead', $projectDetails['project_lead']);
        $this->assertSame('Rp 500.000', $projectDetails['budget_display']);
        $this->assertSame('Rp 125.000', $projectDetails['spent_display']);
        $this->assertSame('Rp 375.000', $projectDetails['remaining_budget_display']);
        $this->assertSame(25, $projectDetails['progress']);
        $this->assertSame('12/9/2026', $transactionDetails['tanggal_display']);
        $this->assertSame('Sukses', $transactionDetails['status']);
        $this->assertSame(125000, $transactionDetails['nominal']);
    }

    public function test_project_absorption_recalculates_after_transaction_changes(): void
    {
        $admin = $this->createAdminUser();
        $projectA = Project::create([
            'nama_proyek' => 'Proyek A',
            'kategori_proyek' => 'teknologi',
            'pagu_anggaran' => 100000,
        ]);
        $projectB = Project::create([
            'nama_proyek' => 'Proyek B',
            'kategori_proyek' => 'renovasi',
            'pagu_anggaran' => 100000,
        ]);

        $this->actingAs($admin)->post('/transaksi', [
            'tipe' => 'keluar',
            'nominal' => 60000,
            'tanggal' => '2026-12-10',
            'kategori' => 'proyek',
            'proyek_id' => $projectA->id,
            'status' => 'Sukses',
        ])->assertRedirect('/transaksi');

        $transaction = Transaction::where('proyek_id', $projectA->id)->firstOrFail();

        $projectData = collect($this->actingAs($admin)->get('/proyek')->viewData('proyekData'));
        $projectAData = $projectData->firstWhere('id', $projectA->id);
        $this->assertSame(60000, $projectAData['spent']);
        $this->assertSame(40000, $projectAData['remaining_budget']);
        $this->assertSame(60, $projectAData['progress']);
        $this->assertSame(60.0, $projectAData['raw_progress']);

        $this->actingAs($admin)->put("/transaksi/{$transaction->id}", [
            'tipe' => 'keluar',
            'nominal' => 120000,
            'tanggal' => '2026-12-10',
            'kategori' => 'proyek',
            'proyek_id' => $projectB->id,
            'status' => 'Sukses',
        ])->assertRedirect('/transaksi');

        $projectData = collect($this->actingAs($admin)->get('/proyek')->viewData('proyekData'));
        $projectAData = $projectData->firstWhere('id', $projectA->id);
        $projectBData = $projectData->firstWhere('id', $projectB->id);
        $this->assertSame(0, $projectAData['spent']);
        $this->assertSame(120000, $projectBData['spent']);
        $this->assertSame(0, $projectBData['remaining_budget']);
        $this->assertSame(100, $projectBData['progress']);
        $this->assertSame(120.0, $projectBData['raw_progress']);
        $this->assertTrue($projectBData['is_over_budget']);

        $this->actingAs($admin)->put("/transaksi/{$transaction->id}", [
            'tipe' => 'masuk',
            'nominal' => 120000,
            'tanggal' => '2026-12-10',
            'kategori' => 'pendapatan',
            'proyek_id' => $projectB->id,
            'status' => 'Sukses',
        ])->assertRedirect('/transaksi');

        $projectData = collect($this->actingAs($admin)->get('/proyek')->viewData('proyekData'));
        $projectBData = $projectData->firstWhere('id', $projectB->id);
        $this->assertSame(0, $projectBData['spent']);

        $this->actingAs($admin)->put("/transaksi/{$transaction->id}", [
            'tipe' => 'keluar',
            'nominal' => 120000,
            'tanggal' => '2026-12-10',
            'kategori' => 'proyek',
            'proyek_id' => $projectB->id,
            'status' => 'Pending',
        ])->assertRedirect('/transaksi');

        $projectData = collect($this->actingAs($admin)->get('/proyek')->viewData('proyekData'));
        $projectBData = $projectData->firstWhere('id', $projectB->id);
        $this->assertSame(0, $projectBData['spent']);

        $this->actingAs($admin)->delete('/transaksi', [
            'ids' => [$transaction->id],
        ])->assertRedirect('/transaksi');

        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);

        $projectData = collect($this->actingAs($admin)->get('/proyek')->viewData('proyekData'));
        $projectBData = $projectData->firstWhere('id', $projectB->id);
        $this->assertSame(0, $projectBData['spent']);
    }

    public function test_project_detail_labels_follow_active_language(): void
    {
        $settings = Setting::query()->create(['bahasa' => 'en']);
        Cache::forget('app_settings');
        View::share('appSettings', $settings);
        app()->setLocale('en');

        $response = $this->actingAs($this->createAdminUser())->get('/proyek');

        $response->assertOk()
            ->assertSee('Project Details')
            ->assertSee('TARGET SCHEDULE')
            ->assertSee('RELATED TRANSACTIONS');
    }

    public function test_user_can_update_settings(): void
    {
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->put('/settings', [
            'bahasa' => 'id',
            'mata_uang' => 'idr',
            'format_tanggal' => 'dd/mm/yyyy',
            'mode_tampilan' => 'dark',
            'notif_email' => 1,
            'notif_sistem' => 1,
        ]);

        $response->assertRedirect('/settings');
        $this->assertDatabaseHas('settings', [
            'user_id' => $user->id,
            'mode_tampilan' => 'dark',
        ]);
    }

    public function test_settings_are_isolated_per_user(): void
    {
        $firstUser = $this->createAdminUser();
        $secondUser = $this->createAdminUser();

        $this->actingAs($firstUser)->put('/settings', [
            'bahasa' => 'en',
            'mode_tampilan' => 'dark',
            'notif_email' => 1,
            'notif_sistem' => 1,
        ])->assertRedirect('/settings');

        $this->actingAs($secondUser)->put('/settings', [
            'bahasa' => 'id',
            'mode_tampilan' => 'light',
            'notif_email' => 0,
            'notif_sistem' => 0,
        ])->assertRedirect('/settings');

        $this->assertDatabaseHas('settings', [
            'user_id' => $firstUser->id,
            'bahasa' => 'en',
            'mode_tampilan' => 'dark',
        ]);
        $this->assertDatabaseHas('settings', [
            'user_id' => $secondUser->id,
            'bahasa' => 'id',
            'mode_tampilan' => 'light',
        ]);

        $firstSettings = $this->actingAs($firstUser)->get('/settings');
        $firstAppSettings = View::shared('appSettings');
        $secondSettings = $this->actingAs($secondUser)->get('/settings');
        $secondAppSettings = View::shared('appSettings');

        $firstSettings->assertOk();
        $secondSettings->assertOk();
        $this->assertSame('en', $firstAppSettings->bahasa);
        $this->assertSame('dark', $firstAppSettings->mode_tampilan);
        $this->assertSame('id', $secondAppSettings->bahasa);
        $this->assertSame('light', $secondAppSettings->mode_tampilan);
    }

    public function test_selected_date_filters_dashboard_and_transactions_and_persists_in_session(): void
    {
        $user = $this->createAdminUser();

        Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 100000,
            'tanggal' => '2026-11-03',
            'kategori' => 'pendapatan',
            'deskripsi' => 'Setoran Awal November',
            'status' => 'Sukses',
            'verifikasi_langsung' => 1,
        ]);
        Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 50000,
            'tanggal' => '2026-11-05',
            'kategori' => 'pendapatan',
            'deskripsi' => 'Setoran Susulan November',
            'status' => 'Sukses',
            'verifikasi_langsung' => 1,
        ]);
        Transaction::create([
            'tipe' => 'keluar',
            'nominal' => 20000,
            'tanggal' => '2026-11-10',
            'kategori' => 'operasional',
            'deskripsi' => 'Belanja Operasional November',
            'status' => 'Sukses',
            'verifikasi_langsung' => 1,
        ]);

        $dashboard = $this->actingAs($user)->get('/dashboard?date=2026-11-03');

        $dashboard->assertSessionHas('global_date', '2026-11-03');
        $dashboard->assertSee('Rp 100.000');
        $dashboard->assertDontSee('Rp 150.000');
        $dashboard->assertDontSee('Setoran Susulan November');

        $transactions = $this->actingAs($user)->get('/transaksi');

        $transactions->assertSee('Setoran Awal November');
        $transactions->assertDontSee('Setoran Susulan November');
        $transactions->assertDontSee('Belanja Operasional November');
    }

    public function test_topbar_renders_date_in_day_month_year_format(): void
    {
        $this->travelTo('2026-12-07 10:00:00');
        $user = $this->createAdminUser();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertSee('7/12/2026');
    }

    public function test_updating_language_keeps_removed_currency_and_date_format_fields(): void
    {
        $user = $this->createSuperadminUser();
        $settings = Setting::query()->create([
            'user_id' => $user->id,
            'bahasa' => 'id',
            'mata_uang' => 'usd',
            'format_tanggal' => 'yyyy-mm-dd',
            'mode_tampilan' => 'light',
            'notif_email' => true,
            'notif_sistem' => true,
        ]);

        $response = $this->actingAs($user)->put('/settings', [
            'bahasa' => 'en',
            'mode_tampilan' => 'dark',
            'notif_email' => 1,
            'notif_sistem' => 0,
        ]);

        $response->assertRedirect('/settings');
        $this->assertDatabaseHas('settings', [
            'id' => $settings->id,
            'bahasa' => 'en',
            'mode_tampilan' => 'dark',
            'mata_uang' => 'usd',
            'format_tanggal' => 'yyyy-mm-dd',
        ]);
    }

    public function test_projects_page_shows_full_totals_regardless_of_active_date(): void
    {
        $user = $this->createAdminUser();
        $project = Project::query()->create([
            'nama_proyek' => 'Proyek Tanpa Filter Tanggal',
            'kategori_proyek' => 'renovasi',
            'pagu_anggaran' => 100000000,
            'status' => 'aktif',
        ]);
        Transaction::create([
            'tipe' => 'keluar',
            'nominal' => 2500000,
            'tanggal' => '2026-12-01',
            'kategori' => 'operasional',
            'proyek_id' => $project->id,
            'deskripsi' => 'Belanja Proyek Desember',
            'status' => 'Sukses',
            'verifikasi_langsung' => 1,
        ]);

        $response = $this->actingAs($user)->get('/proyek?date=2026-11-03');

        $response->assertSee('Proyek Tanpa Filter Tanggal');
        $response->assertSee('Rp 2.500.000');
    }

    public function test_profile_parses_user_agent_into_readable_browser_and_os(): void
    {
        $user = $this->createAdminUser();
        LoginActivity::create([
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36 Edg/120.0.0.0',
            'status' => 'Berhasil',
            'logged_in_at' => now(),
        ]);

        $response = $this->actingAs($user)->get('/profile');

        $response->assertSee('Microsoft Edge • Windows');
    }

    public function test_user_can_search(): void
    {
        $user = $this->createAdminUser();
        Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 250000,
            'tanggal' => '2026-09-22',
            'kategori' => 'operasional',
            'deskripsi' => 'Pembelian Semen khusus',
            'status' => 'Sukses',
            'verifikasi_langsung' => 1,
        ]);

        $response = $this->actingAs($user)->get('/search?q=Semen');
        $response->assertStatus(200);
        $response->assertSee('Pembelian Semen khusus');
    }

    public function test_search_paginates_matching_transactions(): void
    {
        $user = $this->createAdminUser();

        foreach (range(1, 18) as $i) {
            Transaction::create([
                'tipe' => 'masuk',
                'nominal' => 1000 * $i,
                'tanggal' => '2026-09-22',
                'kategori' => 'operasional',
                'deskripsi' => "Pembelian material batch {$i}",
                'status' => 'Sukses',
                'verifikasi_langsung' => 1,
            ]);
        }

        $firstPage = $this->actingAs($user)->get('/search?q=batch');
        $firstPage->assertStatus(200);
        $firstPage->assertSee('Ditemukan 18 transaksi');
        $firstPage->assertSee('Menampilkan 15 dari 18 transaksi');

        $secondPage = $this->actingAs($user)->get('/search?q=batch&transaksi_page=2');
        $secondPage->assertStatus(200);
        $secondPage->assertSee('Menampilkan 3 dari 18 transaksi');
    }

    public function test_search_treats_like_wildcards_as_literal_text(): void
    {
        $user = $this->createAdminUser();

        Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 250000,
            'tanggal' => '2026-09-22',
            'kategori' => 'operasional',
            'deskripsi' => 'Transaksi biasa',
            'status' => 'Sukses',
            'verifikasi_langsung' => 1,
        ]);

        // Tanda "%" harus dicari sebagai karakter literal, bukan wildcard.
        $response = $this->actingAs($user)->get('/search?q=%25');

        $response->assertStatus(200);
        $response->assertSee('Ditemukan 0 transaksi dan 0 proyek');
    }

    public function test_deleting_transaction_soft_deletes_records_activity_and_keeps_proof(): void
    {
        Storage::fake(config('filesystems.receipts'));
        Storage::disk(config('filesystems.receipts'))->put('bukti-transaksi/receipt.jpg', 'dummy-content');

        $user = $this->createAdminUser();
        $transaction = Transaction::create([
            'tipe' => 'keluar',
            'nominal' => 150000,
            'tanggal' => '2026-09-22',
            'kategori' => 'operasional',
            'deskripsi' => 'Pembelian ATK',
            'status' => 'Sukses',
            'verifikasi_langsung' => 1,
            'bukti' => 'bukti-transaksi/receipt.jpg',
        ]);

        $response = $this->actingAs($user)->delete('/transaksi', ['ids' => [$transaction->id]]);

        $response->assertRedirect('/transaksi');
        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);

        // Bukti tetap tersimpan agar transaksi masih bisa dipulihkan.
        Storage::disk(config('filesystems.receipts'))->assertExists('bukti-transaksi/receipt.jpg');

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'transaksi',
            'event' => 'deleted',
            'subject_type' => Transaction::class,
            'subject_id' => $transaction->id,
        ]);
    }

    public function test_force_deleting_transaction_removes_proof_file(): void
    {
        Storage::fake(config('filesystems.receipts'));
        Storage::disk(config('filesystems.receipts'))->put('bukti-transaksi/receipt.jpg', 'dummy-content');

        $transaction = Transaction::create([
            'tipe' => 'keluar',
            'nominal' => 150000,
            'tanggal' => '2026-09-22',
            'kategori' => 'operasional',
            'deskripsi' => 'Pembelian ATK',
            'status' => 'Sukses',
            'verifikasi_langsung' => 1,
            'bukti' => 'bukti-transaksi/receipt.jpg',
        ]);

        $transaction->forceDelete();

        $this->assertDatabaseMissing('transactions', ['id' => $transaction->id]);
        Storage::disk(config('filesystems.receipts'))->assertMissing('bukti-transaksi/receipt.jpg');
    }

    public function test_user_can_export_reports(): void
    {
        $user = $this->createAdminUser();

        $responseExcel = $this->actingAs($user)->get('/laporan/export-excel');
        $responseExcel->assertStatus(200);
        $responseExcel->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $responsePdf = $this->actingAs($user)->get('/laporan/export-pdf');
        $responsePdf->assertStatus(200);
        $responsePdf->assertSee('LAPORAN KAS PERUSAHAAN');
    }

    public function test_admin_cannot_access_superadmin_settings(): void
    {
        $admin = $this->createAdminUser();

        $this->actingAs($admin)->get('/settings')->assertForbidden();
        $this->actingAs($admin)->put('/settings', [
            'bahasa' => 'en',
            'mode_tampilan' => 'dark',
        ])->assertForbidden();
    }

    public function test_login_is_rate_limited_after_too_many_failed_attempts(): void
    {
        $user = $this->createAdminUser();
        $user->update(['email' => 'ratelimit@winner.co.id']);

        foreach (range(1, 5) as $attempt) {
            $this->post('/login', [
                'email' => 'ratelimit@winner.co.id',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'ratelimit@winner.co.id',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString('Terlalu banyak percobaan login', session('errors')->first('email'));
    }

    public function test_reports_and_pdf_respect_custom_date_range_and_calculate_initial_balance(): void
    {
        $admin = $this->createAdminUser();

        Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 500000,
            'tanggal' => '2026-10-15',
            'kategori' => 'pendapatan',
            'rekening_id' => 'BCA - 123',
            'deskripsi' => 'Saldo Sebelum Periode',
            'status' => 'Sukses',
        ]);

        Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 200000,
            'tanggal' => '2026-11-10',
            'kategori' => 'pendapatan',
            'rekening_id' => 'BCA - 123',
            'deskripsi' => 'Masuk Dalam Periode',
            'status' => 'Sukses',
        ]);

        Transaction::create([
            'tipe' => 'keluar',
            'nominal' => 50000,
            'tanggal' => '2026-11-25',
            'kategori' => 'operasional',
            'rekening_id' => 'BCA - 123',
            'deskripsi' => 'Keluar Di Luar Rentang',
            'status' => 'Sukses',
        ]);

        $reportResponse = $this->actingAs($admin)->get('/laporan?start_date=2026-11-01&end_date=2026-11-15');
        $reportResponse->assertOk();
        $recap = collect($reportResponse->viewData('recap'))->firstWhere('account', 'BCA - 123');
        $this->assertSame(500000, $recap['initial']);
        $this->assertSame(200000, $recap['income']);
        $this->assertSame(0, $recap['expense']);
        $this->assertSame(700000, $recap['final']);

        $pdfResponse = $this->actingAs($admin)->get('/laporan/export-pdf?start_date=2026-11-01&end_date=2026-11-15');
        $pdfResponse->assertOk();
        $pdfResponse->assertSee('Masuk Dalam Periode');
        $pdfResponse->assertDontSee('Keluar Di Luar Rentang');
    }

    public function test_successful_expense_cannot_make_company_balance_negative(): void
    {
        $admin = $this->createAdminUser();

        Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 100000,
            'tanggal' => '2026-12-10',
            'kategori' => 'pendapatan',
            'status' => 'Sukses',
        ]);

        $response = $this->actingAs($admin)->from('/transaksi')->post('/transaksi', [
            'tipe' => 'keluar',
            'nominal' => 250000,
            'tanggal' => '2026-12-10',
            'kategori' => 'operasional',
            'deskripsi' => 'Pengeluaran melebihi saldo',
            'status' => 'Sukses',
        ]);

        $response->assertRedirect('/transaksi')
            ->assertSessionHasErrors('nominal');
        $this->assertDatabaseMissing('transactions', ['deskripsi' => 'Pengeluaran melebihi saldo']);
    }

    public function test_superadmin_can_view_audit_log_and_restore_deleted_transaction(): void
    {
        $admin = $this->createAdminUser();
        $superadmin = $this->createSuperadminUser();

        $transaction = Transaction::create([
            'tipe' => 'masuk',
            'nominal' => 300000,
            'tanggal' => '2026-12-10',
            'kategori' => 'pendapatan',
            'deskripsi' => 'Transaksi yang sempat dihapus',
            'status' => 'Sukses',
            'penanggung_jawab_id' => $admin->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->delete('/transaksi', ['ids' => [$transaction->id]])->assertRedirect('/transaksi');
        $this->assertSoftDeleted('transactions', ['id' => $transaction->id]);

        $this->actingAs($admin)->get('/dashboard/audit')->assertForbidden();

        $auditPage = $this->actingAs($superadmin)->get('/dashboard/audit');
        $auditPage->assertOk();
        $auditPage->assertSee('Rp 300.000');

        $this->actingAs($superadmin)
            ->post("/dashboard/audit/{$transaction->id}/restore")
            ->assertRedirect('/dashboard/audit');

        $this->assertNotSoftDeleted('transactions', ['id' => $transaction->id]);
    }
}
