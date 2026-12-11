<?php

namespace Tests\Integration\Commands;

use App\Jobs\FixUbication;
use App\Jobs\ProccessFotos;
use App\Jobs\ProcessContrataciones;
use App\Jobs\ProcessFromExcel;
use App\Jobs\ProcessGeobra;
use App\Jobs\ProcessObrasSSI;
use App\Jobs\ProcessUpdateObra;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Tests\Support\ReadsJobs;
use Tests\Support\SeedsData;
use Tests\TestCase;

class DispatchCommandsTest extends TestCase
{
    use RefreshDatabase, SeedsData, ReadsJobs;

    public function test_update_contrataciones_dispatches_update_for_every_obra_with_snip(): void
    {
        Queue::fake();
        $a = $this->makeObra(['codigo_snip' => '10']);
        $b = $this->makeObra(['codigo_snip' => '20', 'estado_inversion' => 'CERRADO']);
        $this->makeObra(['codigo_snip' => null]);

        $this->artisan('app:update-contrataciones')->assertSuccessful();

        Queue::assertPushed(ProcessContrataciones::class, 2);
        Queue::assertPushed(ProcessContrataciones::class, fn ($j) => $j->id === $a->id && $j->codigoSnip == '10' && $j->method === 'update');
        Queue::assertPushed(ProcessContrataciones::class, fn ($j) => $j->id === $b->id && $j->codigoSnip == '20');
    }

    public function test_update_fotos_dispatches_only_for_active_obras_with_cui(): void
    {
        Queue::fake();
        $active = $this->makeObra(['codigo_unico_inversion' => '111']);
        $this->makeObra(['estado_inversion' => 'CERRADO']);
        $this->makeObra(['codigo_unico_inversion' => null]);

        $this->artisan('app:update-fotos')->assertSuccessful();

        Queue::assertPushed(ProccessFotos::class, 1);
        Queue::assertPushed(ProccessFotos::class, fn ($j) => $this->prop($j, 'id') === $active->id
            && $this->prop($j, 'codigoInversion') == '111'
            && $this->prop($j, 'method') === 'update');
    }

    public function test_update_obra_dispatches_only_for_active_obras_with_name(): void
    {
        Queue::fake();
        $active = $this->makeObra(['nombre_inversion' => 'ACTIVA']);
        $this->makeObra(['estado_inversion' => 'CERRADO']);
        $this->makeObra(['nombre_inversion' => null]);

        $this->artisan('app:update-obra')->assertSuccessful();

        Queue::assertPushed(ProcessUpdateObra::class, 1);
        Queue::assertPushed(ProcessUpdateObra::class, fn ($j) => $this->prop($j, 'id') === $active->id
            && $this->prop($j, 'nombreInversion') === 'ACTIVA');
    }

    public function test_process_ofi_mef_dispatches_ssi_for_active_or_unknown_state_and_delays_fix_ubication(): void
    {
        Queue::fake();
        $active = $this->makeObra(['codigo_unico_inversion' => '111']);
        $unknown = $this->makeObra(['codigo_unico_inversion' => '222', 'estado_inversion' => null]);
        $this->makeObra(['codigo_unico_inversion' => '333', 'estado_inversion' => 'CERRADO']);
        $this->makeObra(['codigo_unico_inversion' => null]);

        $this->artisan('app:process-ofi-mef')->assertSuccessful();

        Queue::assertPushed(ProcessObrasSSI::class, 2);
        Queue::assertPushed(ProcessObrasSSI::class, fn ($j) => $this->prop($j, 'id') === $active->id && $this->prop($j, 'cui') == 111);
        Queue::assertPushed(ProcessObrasSSI::class, fn ($j) => $this->prop($j, 'id') === $unknown->id);
        Queue::assertPushed(FixUbication::class, fn ($j) => $j->delay === 3600);
    }

    public function test_reload_geobra_dispatches_delayed_jobs_only_for_obras_without_location(): void
    {
        Queue::fake();
        $without = $this->makeObra(['codigo_unico_inversion' => '111']);
        $with = $this->makeObra(['codigo_unico_inversion' => '222']);
        $this->makeGeo($with->id);
        $this->makeObra(['codigo_unico_inversion' => null]);

        $this->artisan('app:reloadGeobra')->assertSuccessful();

        Queue::assertPushed(ProcessGeobra::class, 1);
        Queue::assertPushed(ProcessGeobra::class, fn ($j) => $this->prop($j, 'id') === $without->id
            && $this->prop($j, 'codeUnique') == 111
            && $j->delay === 120);
    }

    public function test_process_excel_dispatches_both_sheet_jobs_in_update_mode(): void
    {
        Queue::fake();

        $this->artisan('app:process-excel')->assertSuccessful();

        Queue::assertPushed(ProcessFromExcel::class, 2);
        Queue::assertPushed(ProcessFromExcel::class, fn ($j) => $j->name === 'endpoint_excel_1'
            && $j->method === 'update'
            && $j->data === ['sect' => '', 'dpto' => 0, 'prov' => 0, 'dist' => 0, 'plie' => 16, 'tipo' => 'GR']
            && $j->delay === null);
        Queue::assertPushed(ProcessFromExcel::class, fn ($j) => $j->name === 'endpoint_excel_2'
            && $j->method === 'update'
            && $j->data === ['sect' => '', 'plie' => 0, 'dpto' => '16', 'prov' => 0, 'dist' => 0, 'tipo' => 'DPTO']
            && $j->delay === 1000);
    }

    public function test_clean_logs_deletes_files_in_the_logs_directory(): void
    {
        $storage = sys_get_temp_dir() . '/visobra-' . uniqid();
        File::makeDirectory($storage . '/logs', 0755, true);
        File::put($storage . '/logs/laravel.log', 'x');
        File::put($storage . '/logs/DataHandlerException.log', 'x');
        $this->app->useStoragePath($storage);

        $this->artisan('app:clean-logs')->assertSuccessful();

        $this->assertSame([], File::files($storage . '/logs'));
        File::deleteDirectory($storage);
    }
}
