<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\I18n;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\UserRepository;
use App\Services\AuditLogService;
use App\Services\AuthService;
use App\Validators\Validator;

/**
 * Handles authenticated user profile updates and password changes.
 */
final class ProfileController
{
    private UserRepository $users;
    private AuthService $authService;
    private AuditLogService $audit;

    public function __construct(
        ?UserRepository $users = null,
        ?AuthService $authService = null,
        ?AuditLogService $audit = null
    ) {
        $this->users = $users ?? new UserRepository();
        $this->authService = $authService ?? new AuthService();
        $this->audit = $audit ?? new AuditLogService();
    }

    public function showProfile(Request $request): void
    {
        $user = $this->users->findById(Auth::id());
        Response::html(View::render('staff/profile', [
            'pageTitle' => 'My Profile',
            'profile' => $user,
        ]));
    }

    public function updateProfile(Request $request): void
    {
        $fullName = $request->string('full_name');
        $phone = $request->string('phone');

        $validator = (new Validator())
            ->required('full_name', $fullName, 'Full Name')
            ->length('full_name', $fullName, 2, 120, 'Full Name')
            ->required('phone', $phone, 'Phone Number')
            ->phone('phone', $phone);

        if ($validator->fails()) {
            Session::flash('danger', $validator->firstError());
            Response::redirect('/profile');
        }

        $this->users->updateProfile(Auth::id(), $fullName, $phone);
        $this->audit->log('profile_updated', 'user', Auth::id(), 'success', null, Auth::id(), $request);

        Session::flash('success', 'Your profile has been updated.');
        Response::redirect('/profile');
    }

    public function showChangePassword(Request $request): void
    {
        Response::html(View::render('staff/change_password', [
            'pageTitle' => 'Change Password',
            'mustChange' => (int) (Auth::user()['must_change_password'] ?? 0) === 1,
        ]));
    }

    public function updatePassword(Request $request): void
    {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $result = $this->authService->changePassword(Auth::id(), $current, $new, $confirm, $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Password update failed.'));
            Response::redirect('/profile/password');
        }

        Session::flash('success', 'Your password has been updated securely.');
        Response::redirect('/dashboard');
    }

    public function updateLanguage(Request $request): void
    {
        $requestedLocale = $request->string('locale', I18n::LOCALE_EN);
        $locale = I18n::setLocale($requestedLocale, $request->isHttps());

        $redirectTo = $request->string('redirect_to', '/profile');
        if ($redirectTo === '' || $redirectTo[0] !== '/' || str_starts_with($redirectTo, '//') || preg_match('/[\r\n]/', $redirectTo)) {
            $redirectTo = '/profile';
        }

        $msgKey = $locale === I18n::LOCALE_ZH_HANT
            ? 'Language updated to Traditional Chinese.'
            : 'Language updated to English.';
        Session::flash('success', I18n::t($msgKey));

        Response::redirect($redirectTo);
    }
}
