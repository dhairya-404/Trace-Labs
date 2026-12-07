<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Request;
use Tracelabs\Models\Investigation;
use Tracelabs\Models\User;

class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['user_id'])) {
            $this->redirect('/investigations');
            return;
        }

        $mode = ($request->get('mode') === 'register') ? 'register' : 'login';

        $this->view('auth/login', [
            'pageTitle' => $mode === 'register' ? 'Sign Up — TraceLab' : 'Sign In — TraceLab',
            'mode' => $mode,
            'error' => null,
            'registerError' => null,
            'old' => []
        ], 'auth');
    }

    public function showRegister(Request $request): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_SESSION['user_id'])) {
            $this->redirect('/investigations');
            return;
        }

        $this->view('auth/login', [
            'pageTitle' => 'Create Detective Desk — TraceLab',
            'mode' => 'register',
            'error' => null,
            'registerError' => null,
            'old' => []
        ], 'auth');
    }

    public function login(Request $request): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $email = trim((string)$request->post('email', ''));
        $password = (string)$request->post('password', '');

        User::seedDefaultUser();
        $user = User::authenticate($email, $password);

        if ($user) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];

            // Ensure every user has at least one isolated Detective's Desk
            Investigation::ensurePersonalDeskForUser((int)$user['id'], (string)$user['name']);

            $this->redirect('/investigations');
            return;
        }

        $this->view('auth/login', [
            'pageTitle' => 'Sign In — TraceLab',
            'mode' => 'login',
            'error' => 'Invalid analyst identity or security passkey. Please verify your credentials.',
            'registerError' => null,
            'old' => ['email' => $email]
        ], 'auth');
    }

    public function register(Request $request): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $name = trim((string)$request->post('name', ''));
        $email = strtolower(trim((string)$request->post('email', '')));
        $role = trim((string)$request->post('role', 'Investigator'));
        $password = (string)$request->post('password', '');
        $passwordConfirm = (string)$request->post('password_confirm', '');

        $allowedRoles = [
            'Investigator',
            'Lead Examiner',
            'Incident Responder',
            'Threat Intel Analyst',
            'Faculty Evaluator'
        ];
        if (!in_array($role, $allowedRoles, true)) {
            $role = 'Investigator';
        }

        $error = null;
        if (strlen($name) < 2 || strlen($name) > 80) {
            $error = 'Please enter your full name or badge alias (2–80 characters).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please provide a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Security passkey must be at least 8 characters long.';
        } elseif ($password !== $passwordConfirm) {
            $error = 'Security passkeys do not match. Please re-enter them.';
        } elseif (User::findByEmail($email) !== null) {
            $error = 'An account with this email already exists. Please sign in instead.';
        }

        if ($error !== null) {
            $this->view('auth/login', [
                'pageTitle' => 'Create Detective Desk — TraceLab',
                'mode' => 'register',
                'error' => null,
                'registerError' => $error,
                'old' => [
                    'name' => $name,
                    'email' => $email,
                    'role' => $role
                ]
            ], 'auth');
            return;
        }

        try {
            $userId = User::create([
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'password' => $password
            ]);

            $deskId = Investigation::ensurePersonalDeskForUser($userId, $name);

            session_regenerate_id(true);
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = $role;

            $this->redirect("/investigations/{$deskId}/import?welcome=1");
        } catch (\Throwable $e) {
            $this->view('auth/login', [
                'pageTitle' => 'Create Detective Desk — TraceLab',
                'mode' => 'register',
                'error' => null,
                'registerError' => 'Unable to initialize your account right now. Please try a different email.',
                'old' => [
                    'name' => $name,
                    'email' => $email,
                    'role' => $role
                ]
            ], 'auth');
        }
    }

    public function logout(Request $request): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        session_destroy();
        $this->redirect('/login');
    }
}
