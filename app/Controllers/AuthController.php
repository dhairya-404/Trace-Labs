<?php
declare(strict_types=1);

namespace Tracelabs\Controllers;

use Tracelabs\Core\Controller;
use Tracelabs\Core\Database;
use Tracelabs\Core\Request;
use Tracelabs\Core\Security;
use Tracelabs\Models\User;
use Tracelabs\Services\RoleProfile;
use Tracelabs\Services\StaffAccess;

class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        Security::ensureSession();

        if (isset($_SESSION['user_id'])) {
            $this->redirect(RoleProfile::home($_SESSION['user_role'] ?? null));
            return;
        }

        if (StaffAccess::enabled() && $request->get('mode') === 'register') { $this->redirect('/register'); return; }
        $mode = ($request->get('mode') === 'register') ? 'register' : 'login';
        $next = (string)$request->get('next', '');
        if (!Security::isSafeRedirectPath($next)) {
            $next = '';
        }

        $this->view(StaffAccess::enabled() ? 'auth/staff-login' : 'auth/login', [
            'pageTitle' => $mode === 'register' ? 'Sign Up — TraceLab' : 'Sign In — TraceLab',
            'mode' => $mode,
            'error' => null,
            'registerError' => null,
            'old' => [],
            'next' => $next
        ], 'auth');
    }

    public function showRegister(Request $request): void
    {
        Security::ensureSession();

        if (isset($_SESSION['user_id'])) {
            $this->redirect(RoleProfile::home($_SESSION['user_role'] ?? null));
            return;
        }

        $this->view(StaffAccess::enabled() ? 'auth/staff-register' : 'auth/login', [
            'pageTitle' => 'Create Detective Desk — TraceLab',
            'mode' => 'register',
            'error' => null,
            'registerError' => null,
            'old' => [],
            'next' => ''
        ], 'auth');
    }

    public function login(Request $request): void
    {
        Security::ensureSession();
        if (!$this->requireCsrf($request)) {
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $bucket = 'login:' . $ip;
        $email = trim((string)$request->post('email', ''));
        $password = (string)$request->post('password', '');
        $next = (string)$request->post('next', '');

        if (!Security::checkRateLimit($bucket, 10, 300)) {
            http_response_code(429);
            $this->view(StaffAccess::enabled() ? 'auth/staff-login' : 'auth/login', [
                'pageTitle' => 'Sign In — TraceLab',
                'mode' => 'login',
                'error' => 'Too many sign-in attempts. Please wait 5 minutes before trying again.',
                'registerError' => null,
                'old' => ['email' => $email],
                'next' => Security::isSafeRedirectPath($next) ? $next : ''
            ], 'auth');
            return;
        }

        if (User::demoAccountsEnabled() && (!str_contains($email, '@') || User::isDemoIdentity($email))) {
            User::seedDefaultUser();
        }
        $validIdentifier = filter_var($email, FILTER_VALIDATE_EMAIL) !== false || (User::demoAccountsEnabled() && preg_match('/^[a-z]+$/i', $email));
        $user = $validIdentifier && $password !== '' && strlen($password) <= 72 ? User::authenticate($email, $password) : null;

        $staff = $user && StaffAccess::enabled() ? StaffAccess::onAuthenticated($user) : null;
        if ($user && StaffAccess::enabled() && !$staff) {
            http_response_code(403);
            $this->view('auth/staff-login', ['pageTitle'=>'Sign In — TraceLab',
                'error'=>'This account is not available for staff access. Contact your organization to verify approval.',
                'old'=>['email'=>$email],'next'=>''], 'auth');
            return;
        }
        if ($user) {
            Security::resetRateLimit($bucket);
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['last_activity'] = time();
            if ($staff) $_SESSION['staff_version'] = (int)$staff['version'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            Security::syncSessionCookie();

            $target = Security::isSafeRedirectPath($next) ? $next : (StaffAccess::canManage((int)$user['id']) ? '/staff' : RoleProfile::home($user['role']));
            $this->redirect($target);
            return;
        }

        http_response_code(401);
        $this->view(StaffAccess::enabled() ? 'auth/staff-login' : 'auth/login', [
            'pageTitle' => 'Sign In — TraceLab',
            'mode' => 'login',
            'error' => !StaffAccess::enabled() && !User::demoAccountsEnabled() && preg_match('/@tracelabs?\.local$/iD', $email)
                ? 'This address is for the local demo only. Use Sign Up with your own email or sign in with a registered account.'
                : 'Invalid analyst identity or password. Please verify your credentials.',
            'registerError' => null,
            'old' => ['email' => $email],
            'next' => Security::isSafeRedirectPath($next) ? $next : ''
        ], 'auth');
    }

    public function register(Request $request): void
    {
        Security::ensureSession();
        if (StaffAccess::enabled()) { $this->redeemInvite($request); return; }
        if (!$this->requireCsrf($request)) {
            return;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $bucket = 'register:' . $ip;
        $name = trim((string)$request->post('name', ''));
        $email = strtolower(trim((string)$request->post('email', '')));
        $role = trim((string)$request->post('role', 'Investigator'));
        $password = (string)$request->post('password', '');
        $passwordConfirm = (string)$request->post('password_confirm', '');

        if (!Security::checkRateLimit($bucket, 8, 300)) {
            http_response_code(429);
            $this->view(StaffAccess::enabled() ? 'auth/staff-login' : 'auth/login', [
                'pageTitle' => 'Create Detective Desk — TraceLab',
                'mode' => 'register',
                'error' => null,
                'registerError' => 'Too many registration attempts. Please wait 5 minutes and try again.',
                'old' => ['name' => $name, 'email' => $email, 'role' => $role],
                'next' => ''
            ], 'auth');
            return;
        }

        $error = null;
        $length = preg_match_all('/./us', $name);
        if (!RoleProfile::isPublicRole($role)) {
            $error = 'Choose one of the four operational roles.';
        } elseif ($length < 2 || $length > 80) {
            $error = 'Please enter your full name or badge alias (2–80 characters).';
        } elseif (strlen($email) > 128 || !filter_var($email, FILTER_VALIDATE_EMAIL) || User::isDemoIdentity($email)) {
            $error = 'Please provide a valid email address.';
        } elseif (strlen($password) > 72) {
            $error = 'Password exceeds the 72-byte limit. Use a shorter passphrase.';
        } elseif (preg_match_all('/./us', $password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $passwordConfirm) {
            $error = 'Passwords do not match. Please re-enter them.';
        } elseif (User::findByEmail($email) !== null) {
            $error = 'An account with this email already exists. Please sign in instead.';
        }

        if ($error !== null) {
            http_response_code(400);
            $this->view(StaffAccess::enabled() ? 'auth/staff-login' : 'auth/login', [
                'pageTitle' => 'Create Detective Desk — TraceLab',
                'mode' => 'register',
                'error' => null,
                'registerError' => $error,
                'old' => [
                    'name' => $name,
                    'email' => $email,
                    'role' => $role
                ],
                'next' => ''
            ], 'auth');
            return;
        }

        $db = Database::getConnection();
        try {
            $db->beginTransaction();
            $userId = User::create([
                'name' => $name,
                'email' => $email,
                'role' => $role,
                'password' => $password
            ]);

            $db->commit();

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = $role;
            $_SESSION['last_activity'] = time();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            Security::syncSessionCookie();

            $this->redirect(RoleProfile::home($role));
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $duplicate = in_array((string)$e->getCode(), ['23000', '23505'], true);
            http_response_code($duplicate ? 409 : 503);
            $this->view(StaffAccess::enabled() ? 'auth/staff-login' : 'auth/login', [
                'pageTitle' => 'Create Detective Desk — TraceLab',
                'mode' => 'register',
                'error' => null,
                'registerError' => $duplicate ? 'An account with this email already exists.' : 'Unable to initialize your account right now. Please try again later.',
                'old' => [
                    'name' => $name,
                    'email' => $email,
                    'role' => $role
                ],
                'next' => ''
            ], 'auth');
        }
    }

    private function redeemInvite(Request $request): void
    {
        if (!$this->requireCsrf($request)) return;
        if (isset($_SESSION['user_id'])) { $this->redirect('/dashboard'); return; }
        $email=strtolower(trim((string)$request->post('email','')));
        $name=trim((string)$request->post('name',''));
        $password=(string)$request->post('password','');
        $token=trim((string)$request->post('invite_token',''));
        $error=null;
        if (!Security::checkRateLimit('staff-invite:' . ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),10,300)) {
            http_response_code(429); $error='Too many attempts. Try again in five minutes.';
        } elseif (!StaffAccess::validEmail($email) || preg_match_all('/./us',$name)<2 || preg_match_all('/./us',$name)>80
            || strlen($password)>72 || preg_match_all('/./us',$password)<12 || $password!==(string)$request->post('password_confirm','')) {
            http_response_code(422); $error='Enter the invited email, a 2–80 character name and matching passwords of 12 or more characters (maximum 72 bytes).';
        } else {
            $user=StaffAccess::redeem($token,$email,$name,$password);
            if ($user) {
                if(session_status()===PHP_SESSION_ACTIVE) session_regenerate_id(true);
                $_SESSION=['user_id'=>(int)$user['id'],'user_name'=>$user['name'],'user_role'=>$user['role'],
                    'last_activity'=>time(),'csrf_token'=>bin2hex(random_bytes(32)),'staff_version'=>(int)$user['version']];
                Security::syncSessionCookie();
                $this->redirect(RoleProfile::home($user['role'])); return;
            }
            http_response_code(403); $error='Invitation unavailable. Verify the recipient email and invitation, or ask your organization for a new one.';
        }
        // Never reflect or retain a submitted invitation secret or password.
        $this->view('auth/staff-register',['pageTitle'=>'Accept Staff Invitation — TraceLab','registerError'=>$error,
            'old'=>['email'=>$email,'name'=>$name]],'auth');
    }

    /** Own identity only, useful for verified operator provisioning. */
    public function account(Request $request): void
    {
        $uid=$this->requireAuth();
        if (!$uid) return;
        $user=User::findPublicById($uid);
        if (!$user) { $this->redirect('/login'); return; }
        $this->view('auth/account',['pageTitle'=>'My account — TraceLab','account'=>$user]);
    }

    public function logout(Request $request): void
    {
        Security::ensureSession();
        if (!$this->requireCsrf($request)) {
            return;
        }
        $_SESSION = [];
        Security::clearSessionCookie();
        if (session_status() === PHP_SESSION_ACTIVE && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        $this->redirect('/login');
    }

    public function completeOnboarding(Request $request): void
    {
        $userId = $this->requireAuth(true);
        if ($userId === null) {
            return;
        }
        if (!$this->requireCsrf($request, true)) {
            return;
        }
        User::setOnboardingCompleted($userId, true);
        $this->json(['ok' => true, 'onboarding_completed' => true]);
    }

    public function resetOnboarding(Request $request): void
    {
        $userId = $this->requireAuth(true);
        if ($userId === null) {
            return;
        }
        if (!$this->requireCsrf($request, true)) {
            return;
        }
        User::setOnboardingCompleted($userId, false);
        $this->json(['ok' => true, 'onboarding_completed' => false]);
    }
}
