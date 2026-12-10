<?php

namespace App\Http;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class ActionError
{
    public static function render(HttpExceptionInterface $error, Request $request): ?Response
    {
        $status = $error->getStatusCode();
        if ($request->expectsJson() || $request->isMethodSafe()
            || $request->routeIs('webhooks.*') || ! in_array($status, [403, 409, 419, 422, 429, 503], true)) {
            return null;
        }

        $route = (string) $request->route()?->getName();
        [$title, $help] = match ($status) {
            403 => ['You can’t perform this action', 'Check that you’re using the right account. If you need access, contact the administrator.'],
            409 => ['This action is no longer available', self::conflict($route)],
            419 => ['Your form expired', 'Return to the form and reload it before trying again. If you’re signed out, sign in first.'],
            422 => ['Check the form and try again', self::invalid($route)],
            429 => ['Too many attempts', 'Wait a little before trying again. Repeated submissions won’t make the action finish faster.'],
            503 => ['This action is temporarily unavailable', 'Check its current status before trying again. Contact support if the issue continues.'],
        };

        [$destination, $label] = match (true) {
            str_starts_with($route, 'consultations.') => ['/consultations', 'Open consultations'],
            str_starts_with($route, 'onboarding.'), str_starts_with($route, 'profile.') => ['/onboarding', 'Open your profile setup'],
            str_starts_with($route, 'doctor.credentials'), str_starts_with($route, 'doctor.orientation') => ['/doctor/dashboard', 'Open doctor dashboard'],
            str_starts_with($route, 'admin.staff.') => ['/admin/staff', 'Open staff management'],
            str_starts_with($route, 'admin.doctors.'), str_starts_with($route, 'admin.doctor-invitations.') => ['/admin/doctors', 'Open doctor management'],
            str_starts_with($route, 'admin.settlements.') => ['/admin/settlements', 'Open settlements'],
            str_starts_with($route, 'payment-methods.') => ['/dashboard', 'Open patient dashboard'],
            default => ['/login', 'Open sign-in'],
        };

        return response()->view('sinichi::errors.action', compact('title', 'help', 'destination', 'label'), $status, $error->getHeaders())
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Content-Type-Options', 'nosniff')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Content-Security-Policy', "default-src 'none'; style-src 'self'; base-uri 'none'; frame-ancestors 'none'");
    }

    private static function conflict(string $route): string
    {
        return match ($route) {
            'consultations.request' => 'Check for an active consultation or updated request details before starting another.',
            'consultations.respond' => 'The offer may have expired or been handled already. Check your current offers.',
            'consultations.notes' => 'The draft may have changed in another tab. Check the latest saved version before editing.',
            'consultations.ready' => 'Check that your assessment and plan are saved and that the consultation is still in progress.',
            'consultations.clinical-document.store' => 'The consultation or document changed. Check the latest version before saving again.',
            'consultations.join', 'consultations.leave', 'consultations.complete' => 'The consultation status changed. Open your consultations to see what you can do now.',
            'doctor.orientation.store' => 'Check your doctor dashboard. You may have already completed orientation.',
            'admin.staff.update' => 'Refresh the staff record and confirm the member has verified their email.',
            'admin.settlements.review' => 'Check the latest settlement record before submitting another review.',
            default => 'Open the latest version of the page and check its status before trying again.',
        };
    }

    private static function invalid(string $route): string
    {
        return match ($route) {
            'onboarding.save' => 'Reopen your profile setup and continue from the current step.',
            'doctor.credentials.store' => 'Check the required documents and the file types listed on the upload form.',
            'admin.staff.invite', 'admin.staff.update' => 'Choose at least one permission for a staff member you’re inviting or enabling.',
            'admin.doctors.decide' => 'Choose an available decision and complete the required fields.',
            'admin.settlements.review' => 'Check the reference and required fields on the settlement form.',
            'consultations.clinical-document.store' => 'Check the document type and required fields. For a correction, select a valid prior draft and include a reason.',
            default => 'Return to the form, check the required fields, and confirm that the action is still available.',
        };
    }
}
