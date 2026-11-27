<?php

use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\MapGeoJsonController;
use App\Http\Controllers\ProneGeoJsonController;
use App\Http\Controllers\ReportPdfController;
use App\Http\Controllers\ResponderGeoJsonController;
use App\Livewire\Agencies\Index as AgenciesIndex;
use App\Livewire\Dashboard;
use App\Livewire\DispatchBoard\Index as DispatchBoardIndex;
use App\Livewire\Incidents\Detail as IncidentDetail;
use App\Livewire\Incidents\Index as IncidentsIndex;
use App\Livewire\LiveMap;
use App\Livewire\Monitoring\Index as MonitoringIndex;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\ProneAreas\Index as ProneAreasIndex;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Reports\NarrativeIndex as NarrativeReportsIndex;
use App\Models\NarrativeReport;
use App\Livewire\Responders\Index as RespondersIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\Vehicles\Index as VehiclesIndex;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});

// ---------------------------------------------------------------------------
// CDRRMO dashboard authentication (session-based, restricted role)
// ---------------------------------------------------------------------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])
        ->middleware('throttle:10,1')
        ->name('login.attempt');
});

Route::middleware(['auth', 'cdrrmo'])->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', Dashboard::class)->name('dashboard');
    Route::get('/incidents', IncidentsIndex::class)->name('incidents.index');
    Route::get('/incidents/{incident}', IncidentDetail::class)->name('incidents.show');
    Route::get('/map', LiveMap::class)->name('map');
    Route::get('/responders', RespondersIndex::class)->name('responders.index');
    Route::get('/vehicles', VehiclesIndex::class)->name('vehicles.index');
    Route::get('/dispatch', DispatchBoardIndex::class)->name('dispatch.index');
    Route::get('/notifications', NotificationsIndex::class)->name('notifications.index');
    Route::get('/agencies', AgenciesIndex::class)->name('agencies.index');
    Route::get('/prone-areas', ProneAreasIndex::class)->name('prone-areas.index');
    Route::get('/monitoring', MonitoringIndex::class)->name('monitoring.index');
    Route::get('/reports', ReportsIndex::class)->name('reports.index');
    Route::get('/reports/narratives', NarrativeReportsIndex::class)->name('reports.narratives.index');
    Route::get('/reports/narratives/{report}/download', function (NarrativeReport $report) {
        $disk = Storage::disk('private');
        if (! $disk->exists($report->file_path)) {
            abort(404, 'File not found.');
        }
        return $disk->download($report->file_path, $report->original_filename);
    })->name('reports.narratives.download');
    Route::get('/users', UsersIndex::class)->name('users.index');
});

Route::middleware(['auth', 'cdrrmo'])->get('/map/geojson', MapGeoJsonController::class)->name('map.geojson');
Route::middleware(['auth', 'cdrrmo'])->get('/map/prone-geojson', ProneGeoJsonController::class)->name('map.prone-geojson');
Route::middleware(['auth', 'cdrrmo'])->get('/map/responder-geojson', ResponderGeoJsonController::class)->name('map.responder-geojson');
Route::middleware(['auth', 'cdrrmo'])->get('/reports/pdf', ReportPdfController::class)->name('reports.pdf');
