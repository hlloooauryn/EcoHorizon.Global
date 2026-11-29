<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Carrier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CarrierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Carrier::query();

        if ($request->filled('transport_mode')) {
            $query->where('transport_mode', $request->transport_mode);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('contact_email', 'like', "%{$search}%");
            });
        }

        $carriers = $query->orderBy('transport_mode')->orderBy('name')->paginate(12)->withQueryString();

        return view('admin.carriers.index', compact('carriers'));
    }

    public function create(): View
    {
        return view('admin.carriers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:carriers,code'],
            'transport_mode' => ['required', 'string', 'in:sea,land,air,multimodal'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $carrier = Carrier::create([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'transport_mode' => $validated['transport_mode'],
            'contact_email' => $validated['contact_email'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'website' => $validated['website'] ?? null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        AuditLog::log('CREATE_CARRIER', $carrier, "Created carrier {$carrier->name} ({$carrier->code}).", null, $carrier->toArray());

        return redirect()->route('admin.carriers.index')
            ->with('success', __('Carrier :name created successfully.', ['name' => $carrier->name]));
    }

    public function edit(Carrier $carrier): View
    {
        return view('admin.carriers.edit', compact('carrier'));
    }

    public function update(Request $request, Carrier $carrier): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('carriers', 'code')->ignore($carrier->id)],
            'transport_mode' => ['required', 'string', 'in:sea,land,air,multimodal'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $old = $carrier->toArray();
        $carrier->update([
            'name' => $validated['name'],
            'code' => strtoupper(trim($validated['code'])),
            'transport_mode' => $validated['transport_mode'],
            'contact_email' => $validated['contact_email'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'website' => $validated['website'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        AuditLog::log('UPDATE_CARRIER', $carrier, "Updated carrier {$carrier->name} ({$carrier->code}).", $old, $carrier->toArray());

        return redirect()->route('admin.carriers.index')
            ->with('success', __('Carrier :name updated successfully.', ['name' => $carrier->name]));
    }

    public function destroy(Carrier $carrier): RedirectResponse
    {
        $name = $carrier->name;
        AuditLog::log('DELETE_CARRIER', $carrier, "Deleted carrier {$name}.", $carrier->toArray(), null);
        $carrier->delete();

        return redirect()->route('admin.carriers.index')
            ->with('success', __('Carrier :name deleted successfully.', ['name' => $name]));
    }
}
