<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Home\Dashboard as DashboardController;
use App\Http\Requests\StoreExporterRequest;
use App\Http\Requests\UpdateExporterRequest;
use App\Models\Models\Exporter;
use Illuminate\Http\Request;
use Inertia\Response;

class ExporterController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        return DashboardController::exporterDashboard($request);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreExporterRequest $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(Exporter $exporter)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Exporter $exporter)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateExporterRequest $request, Exporter $exporter)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Exporter $exporter)
    {
        //
    }
}
