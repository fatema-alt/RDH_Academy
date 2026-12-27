<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Certificate;
use App\Models\Enrollment;
use App\Services\CertificateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminCertificateController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');

        $query = Certificate::with(['user', 'course', 'enrollment', 'issuer'])->latest('issued_at');

        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('certificate_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        $certificates = $query->paginate(20)->withQueryString();
        $eligibleEnrollments = Enrollment::with(['user', 'course'])
            ->whereIn('status', ['active', 'completed'])
            ->whereDoesntHave('certificate')
            ->latest()
            ->take(50)
            ->get()
            ->filter(fn (Enrollment $e) => $e->isAccessible() && $e->completionPercentage() >= 100);

        return view('admin.certificates.index', compact('certificates', 'eligibleEnrollments', 'search', 'status'));
    }

    public function issue(Request $request, Enrollment $enrollment, CertificateService $service): RedirectResponse
    {
        $certificate = $service->issueIfEligible($enrollment);

        if (!$certificate) {
            return back()->withErrors([
                'certificate' => 'Student is not eligible yet. Enrollment must be active and 100% of lessons completed.',
            ]);
        }

        $certificate->update(['issued_by' => auth()->id()]);

        return back()->with('status', "Certificate {$certificate->certificate_code} verified/issued.");
    }

    public function revoke(Request $request, Certificate $certificate): RedirectResponse
    {
        $data = $request->validate([
            'revoked_reason' => ['required', 'string', 'max:255'],
        ]);

        $certificate->update([
            'status' => 'revoked',
            'revoked_at' => now(),
            'revoked_reason' => $data['revoked_reason'],
        ]);

        AuditLog::record('certificate.revoked', $certificate, [
            'code' => $certificate->certificate_code,
            'reason' => $data['revoked_reason'],
        ], auth()->id(), $request);

        return back()->with('status', "Certificate {$certificate->certificate_code} has been revoked.");
    }
}
