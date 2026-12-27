<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbandonedCart;
use App\Models\Admission;
use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Course;
use App\Models\CrmFollowUp;
use App\Models\CrmLead;
use App\Models\Enquiry;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\CrmService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AdminCrmController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', CrmLead::class);

        $user = auth()->user();
        $scoped = $user->isScopedAdmissionOfficer();

        $status = (string) $request->query('status', 'all');
        $source = (string) $request->query('source', 'all');
        $search = trim((string) $request->query('q', ''));

        $baseQuery = CrmLead::query()
            ->when($scoped, fn ($q) => $q->where('assigned_to', $user->id));

        $counts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalLeads = (int) $counts->sum();
        $convertedLeads = (int) ($counts['converted'] ?? 0);
        $conversionRate = $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 1) : 0.0;

        $overdueFollowUps = (clone $baseQuery)
            ->whereNotIn('status', ['converted', 'lost'])
            ->whereNotNull('next_follow_up_at')
            ->where('next_follow_up_at', '<', now())
            ->count();

        $pendingFollowUps = (clone $baseQuery)
            ->whereNotIn('status', ['converted', 'lost'])
            ->whereNotNull('next_follow_up_at')
            ->count();

        $stats = [
            'total' => $totalLeads,
            'new' => (int) ($counts['new'] ?? 0),
            'contacted' => (int) ($counts['contacted'] ?? 0),
            'interested' => (int) ($counts['interested'] ?? 0),
            'follow_up' => (int) ($counts['follow_up'] ?? 0),
            'admission_pending' => (int) ($counts['admission_pending'] ?? 0),
            'converted' => $convertedLeads,
            'lost' => (int) ($counts['lost'] ?? 0),
            'pending_follow_ups' => $pendingFollowUps,
            'overdue_follow_ups' => $overdueFollowUps,
            'conversion_rate' => $conversionRate,
        ];

        $sourceStats = (clone $baseQuery)
            ->selectRaw("source, COUNT(*) as total, SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted")
            ->groupBy('source')
            ->get();

        $courseInterest = (clone $baseQuery)
            ->whereNotNull('course_id')
            ->with('course:id,title')
            ->selectRaw('course_id, COUNT(*) as total')
            ->groupBy('course_id')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        $officerStats = CrmLead::query()
            ->whereNotNull('assigned_to')
            ->with('assignedOfficer:id,name')
            ->selectRaw("assigned_to, COUNT(*) as total, SUM(CASE WHEN status = 'converted' THEN 1 ELSE 0 END) as converted")
            ->groupBy('assigned_to')
            ->get();

        $lostReasons = (clone $baseQuery)
            ->where('status', 'lost')
            ->whereNotNull('lost_reason')
            ->selectRaw('lost_reason, COUNT(*) as total')
            ->groupBy('lost_reason')
            ->orderByDesc('total')
            ->take(5)
            ->get();

        $query = (clone $baseQuery)->with(['course', 'assignedOfficer'])->latest();

        if ($status !== 'all' && array_key_exists($status, CrmLead::STAGES)) {
            $query->where('status', $status);
        }
        if ($source !== 'all') {
            $query->where('source', $source);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $leads = $query->paginate(20)->withQueryString();
        $courses = Course::orderBy('title')->get();
        $officers = User::whereHas('roles', fn ($q) => $q->where('is_staff', true))->orderBy('name')->get();

        return view('admin.crm.index', compact(
            'stats', 'sourceStats', 'courseInterest', 'officerStats', 'lostReasons',
            'leads', 'courses', 'officers', 'status', 'source', 'search'
        ));
    }

    public function store(Request $request, CrmService $crm): RedirectResponse
    {
        Gate::authorize('create', CrmLead::class);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'course_id' => ['nullable', 'exists:courses,id'],
            'source' => ['required', 'in:manual,website_enquiry,free_session,abandoned_cart,referral,social_ad'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (!empty($data['email']) || !empty($data['phone'])) {
            $dup = $crm->findDuplicateOpenLead($data['email'] ?? null, $data['phone'] ?? null);
            if ($dup) {
                return back()->withErrors(['lead' => "An active lead already exists for this contact ({$dup->name} — #{$dup->id})."]);
            }
        }

        $assignedTo = $data['assigned_to'] ?? (auth()->user()->isScopedAdmissionOfficer() ? auth()->id() : null);

        $lead = CrmLead::create(array_merge($data, [
            'email' => !empty($data['email']) ? strtolower(trim($data['email'])) : null,
            'assigned_to' => $assignedTo,
            'status' => 'new',
            'created_by' => auth()->id(),
        ]));

        AuditLog::record('crm_lead.created', $lead, ['source' => $lead->source], auth()->id(), $request);

        return redirect()->route('admin.crm.show', $lead)->with('status', "Lead '{$lead->name}' created.");
    }

    public function show(CrmLead $lead): View
    {
        Gate::authorize('view', $lead);

        $lead->load(['course', 'assignedOfficer', 'followUps.officer', 'admission.course', 'convertedUser']);
        $courses = Course::orderBy('title')->get();
        $batches = Batch::orderBy('name')->get();
        $officers = User::whereHas('roles', fn ($q) => $q->where('is_staff', true))->orderBy('name')->get();

        return view('admin.crm.show', compact('lead', 'courses', 'batches', 'officers'));
    }

    public function updateStage(Request $request, CrmLead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $data = $request->validate([
            'status' => ['required', 'in:new,contacted,interested,follow_up,admission_pending,lost'],
            'lost_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $old = $lead->status;
        $lead->update([
            'status' => $data['status'],
            'lost_reason' => $data['status'] === 'lost' ? ($data['lost_reason'] ?? 'Unspecified') : $lead->lost_reason,
            'notes' => $data['notes'] ?? $lead->notes,
        ]);

        AuditLog::record('crm_lead.stage_changed', $lead, [
            'from' => $old,
            'to' => $lead->status,
        ], auth()->id(), $request);

        return back()->with('status', "Lead moved to " . CrmLead::STAGES[$lead->status] . ".");
    }

    public function assign(Request $request, CrmLead $lead): RedirectResponse
    {
        Gate::authorize('assign', $lead);

        $data = $request->validate([
            'assigned_to' => ['nullable', 'exists:users,id'],
        ]);

        $lead->update(['assigned_to' => $data['assigned_to'] ?? null]);

        if ($lead->assigned_to && $lead->assigned_to !== auth()->id()) {
            UserNotification::notifyUser(
                $lead->assigned_to,
                'New Lead Assigned',
                "Lead {$lead->name} has been assigned to you.",
                'info',
                route('admin.crm.show', $lead)
            );
        }

        AuditLog::record('crm_lead.assigned', $lead, ['assigned_to' => $lead->assigned_to], auth()->id(), $request);

        return back()->with('status', 'Lead assignment updated.');
    }

    public function storeFollowUp(Request $request, CrmLead $lead): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $data = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'reminder_at' => ['nullable', 'date'],
            'outcome' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $followUp = CrmFollowUp::create([
            'crm_lead_id' => $lead->id,
            'assigned_to' => $lead->assigned_to ?? auth()->id(),
            'scheduled_at' => $data['scheduled_at'],
            'reminder_at' => $data['reminder_at'] ?? null,
            'outcome' => $data['outcome'] ?? 'pending',
            'notes' => $data['notes'] ?? null,
            'created_by' => auth()->id(),
        ]);

        $lead->update([
            'next_follow_up_at' => $data['scheduled_at'],
            'status' => $lead->status === 'new' ? 'follow_up' : $lead->status,
        ]);

        AuditLog::record('crm_follow_up.scheduled', $followUp, ['lead_id' => $lead->id], auth()->id(), $request);

        return back()->with('status', 'Follow-up scheduled.');
    }

    public function completeFollowUp(Request $request, CrmFollowUp $followUp): RedirectResponse
    {
        Gate::authorize('update', $followUp->lead);

        $data = $request->validate([
            'outcome' => ['required', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $followUp->update([
            'outcome' => $data['outcome'],
            'notes' => $data['notes'] ?? $followUp->notes,
            'completed_at' => now(),
        ]);

        return back()->with('status', 'Follow-up marked completed.');
    }

    public function convert(Request $request, CrmLead $lead, CrmService $crm): RedirectResponse
    {
        Gate::authorize('update', $lead);

        $data = $request->validate([
            'course_id' => ['required', 'exists:courses,id'],
            'batch_id' => ['nullable', 'exists:batches,id'],
            'payment_status' => ['required', 'in:unpaid,partial,paid,waived'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $admission = $crm->convertLead(
            $lead,
            (int) $data['course_id'],
            !empty($data['batch_id']) ? (int) $data['batch_id'] : null,
            $data['payment_status'],
            auth()->user(),
            $data['notes'] ?? null
        );

        return redirect()->route('admin.crm.admissions')
            ->with('status', "Lead converted! Admission {$admission->application_number} created.");
    }

    public function destroy(Request $request, CrmLead $lead): RedirectResponse
    {
        Gate::authorize('delete', $lead);

        $name = $lead->name;
        $lead->delete();
        AuditLog::record('crm_lead.deleted', null, ['name' => $name], auth()->id(), $request);

        return redirect()->route('admin.crm.index')->with('status', "Lead '{$name}' deleted.");
    }

    public function admissions(Request $request): View
    {
        Gate::authorize('viewAny', CrmLead::class);

        $status = (string) $request->query('status', 'all');
        $query = Admission::with(['user', 'course', 'batch', 'enrollment', 'processor'])->latest();

        if ($status !== 'all') {
            $query->where('admission_status', $status);
        }

        $admissions = $query->paginate(20)->withQueryString();

        return view('admin.crm.admissions', compact('admissions', 'status'));
    }

    public function confirmAdmission(Request $request, Admission $admission): RedirectResponse
    {
        Gate::authorize('assign', CrmLead::class);

        DB::transaction(function () use ($admission, $request) {
            $admission->update([
                'admission_status' => 'confirmed',
                'payment_status' => $admission->payment_status === 'unpaid' ? 'paid' : $admission->payment_status,
                'confirmed_at' => now(),
                'processed_by' => auth()->id(),
            ]);

            if ($admission->enrollment) {
                $admission->enrollment->update(['status' => 'active']);
            }

            AuditLog::record('admission.confirmed', $admission, [
                'application_number' => $admission->application_number,
            ], auth()->id(), $request);
        });

        return back()->with('status', "Admission {$admission->application_number} confirmed.");
    }

    public function syncSources(CrmService $crm): RedirectResponse
    {
        Gate::authorize('create', CrmLead::class);

        $count = 0;
        foreach (Enquiry::latest()->take(100)->get() as $enquiry) {
            $lead = $crm->captureFromEnquiry($enquiry);
            if ($lead->wasRecentlyCreated) {
                $count++;
            }
        }

        foreach (AbandonedCart::latest()->take(100)->get() as $cart) {
            $lead = $crm->captureFromAbandonedCart($cart);
            if ($lead && $lead->wasRecentlyCreated) {
                $count++;
            }
        }

        return back()->with('status', "Synced {$count} new lead(s) from enquiries and abandoned carts.");
    }
}
