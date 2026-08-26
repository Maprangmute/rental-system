<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(): View
    {
        return view('expenses.index', [
            'expenses' => Expense::query()->with(['property', 'room'])->latest('expense_date')->paginate(20),
            'properties' => Property::query()->orderBy('name')->get(),
            'rooms' => Room::query()->orderBy('room_number')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'property_id' => ['nullable', 'exists:properties,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
            'category' => ['required', 'string', 'max:120'],
            'expense_date' => ['required', 'date'],
            'description' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0'],
        ]);

        Expense::query()->create($data + ['created_by' => auth()->id()]);

        return back()->with('status', 'บันทึกรายจ่ายเรียบร้อย');
    }
}
