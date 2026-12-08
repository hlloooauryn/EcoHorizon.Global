<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Throwable;

class DelayThresholdController extends Controller
{
    public function edit(): View
    {
        $thresholds = SystemSetting::delayThresholds();
        $settings = collect();

        try {
            if (Schema::hasTable('system_settings')) {
                $settings = SystemSetting::whereIn('key', array_keys($thresholds))
                    ->with('updatedBy:id,name,email')
                    ->get()
                    ->keyBy('key');
            }
        } catch (Throwable) {
            $settings = collect();
        }

        return view('admin.delay-thresholds.edit', compact('thresholds', 'settings'));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'delay_grace_hours' => ['required', 'integer', 'min:0', 'max:168'],
            'delay_low_max_hours' => ['required', 'integer', 'min:1', 'max:240'],
            'delay_medium_max_hours' => ['required', 'integer', 'gt:delay_low_max_hours', 'max:480'],
            'delay_high_max_hours' => ['required', 'integer', 'gt:delay_medium_max_hours', 'max:720'],
        ]);

        $result = SystemSetting::updateDelayThresholds($validated, auth()->id());

        AuditLog::log(
            'UPDATE_DELAY_THRESHOLD',
            $result['primary'],
            'Updated global delay threshold & severity escalation rules.',
            $result['old'],
            $result['new']
        );

        return redirect()
            ->route('admin.delay-thresholds.edit')
            ->with('success', __('Delay threshold rules updated successfully.'));
    }
}
