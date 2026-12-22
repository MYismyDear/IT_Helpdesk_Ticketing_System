<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Auth;
use App\Helpers\Request;
use App\Helpers\Response;
use App\Helpers\Session;
use App\Helpers\View;
use App\Repositories\DepartmentRepository;
use App\Services\AuthService;

/**
 * Handles login, self-registration, logout, password reset, and account invitations.
 */
final class AuthController
{
    private AuthService $authService;
    private DepartmentRepository $departments;

    public function __construct(?AuthService $authService = null, ?DepartmentRepository $departments = null)
    {
        $this->authService = $authService ?? new AuthService();
        $this->departments = $departments ?? new DepartmentRepository();
    }

    public function showLogin(Request $request): void
    {
        if (Session::get('auth_user_id', 0) > 0) {
            Response::redirect('/dashboard');
        }

        Response::html(View::render('auth/login', [
            'pageTitle' => 'Sign In',
        ], 'layouts/auth'));
    }

    public function login(Request $request): void
    {
        $email = $request->string('email');
        $password = (string) ($_POST['password'] ?? '');

        $result = $this->authService->login($email, $password, $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Authentication failed.'));
            Session::flash('old_email', $email);
            Response::redirect('/login');
        }

        if (!empty($result['must_change_password'])) {
            Session::flash('warning', 'Please update your temporary password before continuing.');
            Response::redirect('/profile/password');
        }

        Response::redirect('/dashboard');
    }

    public function showRegister(Request $request): void
    {
        if (Session::get('auth_user_id', 0) > 0) {
            Response::redirect('/dashboard');
        }

        Response::html(View::render('auth/register', [
            'pageTitle' => 'Employee Registration',
            'departments' => $this->departments->all(true),
        ], 'layouts/auth'));
    }

    public function register(Request $request): void
    {
        $result = $this->authService->register($_POST, $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Registration failed.'));
            Response::redirect('/register');
        }

        Session::flash('success', 'Account registered successfully. You may now sign in.');
        Response::redirect('/login');
    }

    public function logout(Request $request): void
    {
        $this->authService->logout($request);
        Session::start($request->isHttps());
        Session::flash('success', 'You have been signed out securely.');
        Response::redirect('/login');
    }

    public function showForgotPassword(Request $request): void
    {
        Response::html(View::render('auth/forgot_password', [
            'pageTitle' => 'Forgot Password',
        ], 'layouts/auth'));
    }

    public function sendResetLink(Request $request): void
    {
        $email = $request->string('email');
        if ($email !== '') {
            $this->authService->requestPasswordReset($email, $request);
        }
        // Generic response to prevent account enumeration
        Session::flash('success', 'If an active account matches that email address, a password reset link has been generated.');
        Response::redirect('/login');
    }

    public function showResetPassword(Request $request): void
    {
        $token = $request->string('token');
        Response::html(View::render('auth/reset_password', [
            'pageTitle' => 'Reset Password',
            'token' => $token,
        ], 'layouts/auth'));
    }

    public function resetPassword(Request $request): void
    {
        $token = $request->string('token');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $result = $this->authService->completePasswordReset($token, $password, $confirm, $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Password reset failed.'));
            Response::redirect('/reset-password?token=' . urlencode($token));
        }

        Session::flash('success', 'Your password has been reset. You may now sign in.');
        Response::redirect('/login');
    }

    public function showAcceptInvite(Request $request): void
    {
        $token = $request->string('token');
        Response::html(View::render('auth/accept_invite', [
            'pageTitle' => 'Complete Account Setup',
            'token' => $token,
        ], 'layouts/auth'));
    }

    public function acceptInvite(Request $request): void
    {
        $token = $request->string('token');
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        $result = $this->authService->acceptInvitation($token, $password, $confirm, $request);
        if (!$result['ok']) {
            Session::flash('danger', (string) ($result['error'] ?? 'Account setup failed.'));
            Response::redirect('/accept-invite?token=' . urlencode($token));
        }

        Session::flash('success', 'Your account password is set. You may now sign in.');
        Response::redirect('/login');
    }
}
