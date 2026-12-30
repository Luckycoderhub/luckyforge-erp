<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\DemoLead;
use App\Services\CustomPhpMailerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DemoLeadController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (!CompanySetting::getSettings()->demo_gate_enabled) {
            return redirect()->route('login');
        }

        return view('auth.demo.register');
    }

    public function store(Request $request, CustomPhpMailerService $mailer): RedirectResponse
    {
        if (!CompanySetting::getSettings()->demo_gate_enabled) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:128'],
            'phone' => ['required', 'string', 'max:32'],
            'email' => ['required', 'email', 'max:160'],
            'purpose' => ['nullable', 'string', 'max:2000'],
        ]);

        $lead = DemoLead::create([
            ...$validated,
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 1000),
        ]);

        $otpSent = $this->issueOtp($lead, $mailer);
        $request->session()->put([
            'demo_gate_lead_id' => $lead->id,
            'demo_gate_otp_attempts' => 0,
        ]);

        $response = redirect()->route('demo.verify');

        return $otpSent
            ? $response->with('success', 'A verification code has been sent to your email address.')
            : $response->with('warning', 'We could not send your verification code. Check your email address or request a new code shortly.');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $lead = $this->sessionLead($request);
        if (!$lead) {
            return redirect()->route('demo.register')
                ->withErrors(['email' => 'Please register before requesting a verification code.']);
        }

        return view('auth.demo.verify-otp', compact('lead'));
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate([
            'otp' => ['required', 'digits:6'],
        ]);

        $lead = $this->sessionLead($request);
        if (!$lead) {
            return redirect()->route('demo.register')
                ->withErrors(['email' => 'Your registration session expired. Please register again.']);
        }

        $attempts = (int) $request->session()->get('demo_gate_otp_attempts', 0);
        if ($attempts >= 5) {
            return back()->withErrors(['otp' => 'Too many incorrect attempts. Request a new code to continue.']);
        }

        $request->session()->increment('demo_gate_otp_attempts');
        if (
            !$lead->otp_code
            || !$lead->otp_expires_at
            || $lead->otp_expires_at->isPast()
            || !Hash::check($request->string('otp')->toString(), $lead->otp_code)
        ) {
            return back()->withErrors(['otp' => 'The code is invalid or expired. Please check it or request a new code.']);
        }

        $lead->forceFill([
            'verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ])->save();

        $request->session()->regenerate();
        $request->session()->put([
            'demo_gate_lead_id' => $lead->id,
            'demo_gate_verified_at' => now()->timestamp,
        ]);
        $request->session()->forget('demo_gate_otp_attempts');

        return redirect()->route('login')
            ->with('success', 'Email verified. You can now access the ERP demo.');
    }

    public function resend(Request $request, CustomPhpMailerService $mailer): RedirectResponse
    {
        $lead = $this->sessionLead($request);
        if (!$lead) {
            return redirect()->route('demo.register')
                ->withErrors(['email' => 'Your registration session expired. Please register again.']);
        }

        $otpSent = $this->issueOtp($lead, $mailer);
        $request->session()->put('demo_gate_otp_attempts', 0);

        return $otpSent
            ? back()->with('success', 'A new verification code has been sent.')
            : back()->with('warning', 'We could not send a new verification code. Please try again shortly.');
    }

    private function sessionLead(Request $request): ?DemoLead
    {
        $leadId = $request->session()->get('demo_gate_lead_id');

        return $leadId ? DemoLead::find($leadId) : null;
    }

    public function debugLiveMail(Request $request, CustomPhpMailerService $mailer): JsonResponse
    {
        $user = $request->user();
        $result = $mailer->send(
            $user->email,
            $user->name,
            'ERP live mail diagnostic',
            '<p>This message confirms that the ERP direct SMTP mail transport is working.</p>'
        );

        return response()->json([
            'success' => $result['success'],
            'message' => $result['success']
                ? 'A diagnostic email was sent to your account email address.'
                : 'The diagnostic email could not be sent. Review the application log for details.',
        ], $result['success'] ? 200 : 502);
    }

    private function issueOtp(DemoLead $lead, CustomPhpMailerService $mailer): bool
    {
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $lead->forceFill([
            'otp_code' => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(10),
            'verified_at' => null,
        ])->save();

        $otpSent = $this->sendMail(
            $mailer,
            $lead,
            $lead->email,
            'Your ERP demo verification code',
            view('emails.demo-otp', ['name' => $lead->name, 'otp' => $otp])->render(),
            'demo OTP'
        );

        $this->sendMail(
            $mailer,
            $lead,
            config('mail.demo_recipient'),
            'New ERP demo lead: '.$lead->name,
            view('emails.demo-sales-alert', ['lead' => $lead])->render(),
            'sales alert'
        );

        return $otpSent;
    }

    private function sendMail(
        CustomPhpMailerService $mailer,
        DemoLead $lead,
        string $recipient,
        string $subject,
        string $htmlBody,
        string $purpose
    ): bool
    {
        try {
            $result = $mailer->send($recipient, $purpose === 'demo OTP' ? $lead->name : 'Sales Team', $subject, $htmlBody);
            if ($result['success']) {
                return true;
            }

            Log::error('Demo lead email delivery failed.', [
                'purpose' => $purpose,
                'lead_id' => $lead->id,
                'lead_email' => $lead->email,
                'recipient' => $recipient,
                'error' => $result['error'],
            ]);

            return false;
        } catch (\Throwable $exception) {
            Log::error('Demo lead email delivery failed.', [
                'purpose' => $purpose,
                'lead_id' => $lead->id,
                'lead_email' => $lead->email,
                'recipient' => $recipient,
                'code' => $exception->getCode(),
                'exception' => $exception,
            ]);

            return false;
        }
    }
}
