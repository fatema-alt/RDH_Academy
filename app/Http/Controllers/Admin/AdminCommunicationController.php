<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\CommunicationLog;
use App\Models\CommunicationTemplate;
use App\Models\User;
use App\Services\CommunicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class AdminCommunicationController extends Controller
{
    public function index(): View
    {
        $templates = CommunicationTemplate::latest()->get();
        $logs = CommunicationLog::with('user')->latest()->paginate(20);
        $users = User::orderBy('name')->take(100)->get(['id', 'name', 'email', 'phone', 'email_opt_in', 'sms_opt_in', 'whatsapp_opt_in']);

        return view('admin.communications.index', compact('templates', 'logs', 'users'));
    }

    public function storeTemplate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'event_key' => ['required', 'string', 'max:60'],
            'channel' => ['required', 'in:email,sms,whatsapp'],
            'subject' => ['nullable', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:3000'],
        ]);

        preg_match_all('/\{\{(\w+)\}\}/', $data['body'] . ' ' . ($data['subject'] ?? ''), $matches);

        $template = CommunicationTemplate::create(array_merge($data, [
            'variables' => array_values(array_unique($matches[1] ?? [])),
            'is_active' => true,
        ]));

        AuditLog::record('communication_template.created', $template, ['channel' => $template->channel, 'event_key' => $template->event_key]);

        return back()->with('status', "Template '{$template->name}' created.");
    }

    public function send(Request $request, CommunicationService $service): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'recipient' => ['nullable', 'string', 'max:190'],
            'channel' => ['required', 'in:email,sms,whatsapp'],
            'event_key' => ['required', 'string', 'max:60'],
            'subject' => ['nullable', 'string', 'max:190'],
            'body' => ['required', 'string', 'max:3000'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $user = !empty($data['user_id']) ? User::find($data['user_id']) : null;
        $recipient = trim((string) ($data['recipient'] ?? ''));

        if ($recipient === '' && $user) {
            $recipient = $data['channel'] === 'email' ? $user->email : ($user->phone ?: $user->email);
        }

        if ($recipient === '') {
            return back()->withErrors(['recipient' => 'Please select a user or enter a recipient.']);
        }

        $log = $service->send(
            $user,
            $data['channel'],
            $recipient,
            $data['event_key'],
            $data['subject'] ?? null,
            $data['body'],
            ['name' => $user?->name ?? 'Student'],
            !empty($data['scheduled_at']) ? Carbon::parse($data['scheduled_at']) : null,
            auth()->id()
        );

        return back()->with('status', "Communication logged with status: {$log->status}" . ($log->provider_note ? " ({$log->provider_note})" : ''));
    }

    public function updatePreferences(Request $request, User $user): RedirectResponse
    {
        $user->update([
            'email_opt_in' => $request->boolean('email_opt_in'),
            'sms_opt_in' => $request->boolean('sms_opt_in'),
            'whatsapp_opt_in' => $request->boolean('whatsapp_opt_in'),
        ]);

        return back()->with('status', "Communication preferences updated for {$user->name}.");
    }
}
