<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRentalRequest;
use App\Models\Rental;
use App\Services\RentalService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RentalController extends Controller
{
    public function __construct(private readonly RentalService $service) {}

    public function store(StoreRentalRequest $request)
    {
        return response()->json($this->service->create($request->validated()), 201);
    }

    public function update(StoreRentalRequest $request, Rental $rental)
    {
        return response()->json($this->service->update($rental, $request->validated()));
    }

    public function pendingReturns()
    {
        return response()->json($this->service->pendingReturns());
    }

    public function history(Request $request)
    {
        $phone = $request->validate(['phone' => ['required', 'string', 'max:30']])['phone'];

        return response()->json($this->service->historyByPhone($phone));
    }

    public function status(Request $request, Rental $rental)
    {
        $status = $request->validate([
            'status' => ['required', Rule::in(['dipesan', 'diambil', 'kembali', 'batal'])],
        ])['status'];

        return response()->json($this->service->changeStatus($rental, $status));
    }
}
