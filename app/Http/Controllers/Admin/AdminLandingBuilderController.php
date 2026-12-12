<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Services\LandingPageBuilderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminLandingBuilderController extends Controller
{
    public function index(LandingPageBuilderService $builder): View
    {
        $sections = $builder->getSections();
        return view('admin.landing-builder', compact('sections'));
    }

    public function save(Request $request, LandingPageBuilderService $builder): RedirectResponse
    {
        $data = $request->validate([
            'sections_json' => ['required', 'string'],
            'founder_image_file' => ['nullable', 'image', 'max:5120'],
        ]);

        $sections = json_decode($data['sections_json'], true);
        if (!is_array($sections)) {
            return back()->withErrors(['sections_json' => 'Invalid builder data.']);
        }

        if ($request->hasFile('founder_image_file')) {
            $storedPath = $request->file('founder_image_file')->store('landing', 'public');
            foreach ($sections as &$section) {
                if (($section['id'] ?? '') === 'founder_intro') {
                    $section['image'] = '/storage/' . $storedPath;
                }
            }
            unset($section);
        }

        $builder->saveSections($sections);
        AuditLog::record('landing_builder.updated', null, ['section_count' => count($sections)]);

        return back()->with('status', 'Landing page sections published and live preview updated.');
    }

    public function reset(LandingPageBuilderService $builder): RedirectResponse
    {
        $builder->resetToDefault();
        AuditLog::record('landing_builder.reset');

        return back()->with('status', 'Landing page reset to default template.');
    }
}
