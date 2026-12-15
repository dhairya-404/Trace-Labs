<?php
$activeMode = ($mode ?? 'login') === 'register' ? 'register' : 'login';
$old = $old ?? [];
?>
<div class="auth-card">
    <!-- Brand Header -->
    <div class="auth-brand">
        <svg width="24" height="24" viewBox="0 0 64 64" fill="none">
            <rect width="64" height="64" rx="4" fill="#FAFAF9"/>
            <circle cx="32" cy="32" r="22" stroke="#D6D3D1" stroke-width="2" stroke-dasharray="8 6"/>
            <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="#1D4ED8" stroke-width="4" stroke-linecap="round"/>
            <circle cx="32" cy="32" r="6" fill="#1D4ED8"/>
            <circle cx="32" cy="32" r="3" fill="#FFFFFF"/>
            <line x1="32" y1="32" x2="48" y2="16" stroke="#1D4ED8" stroke-width="3" stroke-linecap="round"/>
        </svg>
        <span class="auth-brand-name">TRACELAB</span>
        <span style="font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-muted); border: 1px solid var(--rule-hairline); padding: 1px 5px; border-radius: 2px; margin-left: auto;">v1.0</span>
    </div>

    <div class="auth-title"><?= $activeMode === 'register' ? 'Create Account' : 'Sign In' ?></div>
    <div class="auth-subtitle">Digital Forensics &amp; Activity Investigation Platform</div>

    <!-- Mode Tabs -->
    <div style="display: flex; border: 1px solid var(--rule-hairline); border-radius: 2px; margin-bottom: var(--sp-6); overflow: hidden;">
        <button type="button"
                id="tabLogin"
                onclick="switchAuthTab('login')"
                style="flex: 1; padding: var(--sp-2) var(--sp-3); font-family: var(--font-mono); font-size: var(--text-sm); font-weight: <?= $activeMode === 'login' ? '600' : '400' ?>; background: <?= $activeMode === 'login' ? 'var(--bg-ruled)' : 'var(--bg-sheet)' ?>; color: <?= $activeMode === 'login' ? 'var(--ink-primary)' : 'var(--ink-secondary)' ?>; border: none; border-right: 1px solid var(--rule-hairline); cursor: pointer; transition: background 0.1s ease;">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>
        <button type="button"
                id="tabRegister"
                onclick="switchAuthTab('register')"
                style="flex: 1; padding: var(--sp-2) var(--sp-3); font-family: var(--font-mono); font-size: var(--text-sm); font-weight: <?= $activeMode === 'register' ? '600' : '400' ?>; background: <?= $activeMode === 'register' ? 'var(--bg-ruled)' : 'var(--bg-sheet)' ?>; color: <?= $activeMode === 'register' ? 'var(--ink-primary)' : 'var(--ink-secondary)' ?>; border: none; cursor: pointer; transition: background 0.1s ease;">
            <i class="bi bi-person-plus me-1"></i> Sign Up
        </button>
    </div>

    <!-- SIGN IN PANEL -->
    <div id="panelLogin" style="display: <?= $activeMode === 'login' ? 'block' : 'none' ?>;">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" style="margin-bottom: var(--sp-4);">
                <i class="bi bi-exclamation-circle me-2"></i><?= \Tracelabs\Core\View::escape($error) ?>
            </div>
        <?php endif; ?>

        <form action="/login" method="POST" autocomplete="off">
            <div style="margin-bottom: var(--sp-4);">
                <label for="email" class="form-label-auth">Email or Username</label>
                <input type="text"
                       class="form-control"
                       id="email"
                       name="email"
                       value="<?= \Tracelabs\Core\View::escape($old['email'] ?? ($_POST['email'] ?? '')) ?>"
                       placeholder="analyst@organization.com"
                       required
                       autofocus
                       autocomplete="off">
            </div>

            <div style="margin-bottom: var(--sp-4);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <label for="password" class="form-label-auth" style="margin-bottom: 0;">Password</label>
                </div>
                <div style="position: relative;">
                    <input type="password"
                           class="form-control"
                           id="password"
                           name="password"
                           placeholder="Enter password..."
                           required
                           autocomplete="new-password"
                           style="padding-right: 40px;">
                    <button type="button"
                            onclick="togglePassword('password', 'eyeIcon')"
                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--ink-muted); padding: 0;"
                            title="Show/Hide password">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: var(--sp-3);">
                Sign In <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </form>
    </div>

    <!-- SIGN UP PANEL -->
    <div id="panelRegister" style="display: <?= $activeMode === 'register' ? 'block' : 'none' ?>;">
        <?php if (!empty($registerError)): ?>
            <div class="alert alert-danger" style="margin-bottom: var(--sp-4);">
                <i class="bi bi-exclamation-circle me-2"></i><?= \Tracelabs\Core\View::escape($registerError) ?>
            </div>
        <?php endif; ?>

        <div style="background: var(--bg-paper); border: 1px solid var(--rule-hairline); border-radius: 2px; padding: var(--sp-2) var(--sp-3); margin-bottom: var(--sp-4); font-family: var(--font-mono); font-size: var(--text-xs); color: var(--ink-secondary);">
            <i class="bi bi-info-circle me-1"></i> Creates your own isolated workspace — no shared demo conflicts.
        </div>

        <form action="/register" method="POST" autocomplete="off">
            <div style="margin-bottom: var(--sp-4);">
                <label for="reg_name" class="form-label-auth">Name</label>
                <input type="text"
                       class="form-control"
                       id="reg_name"
                       name="name"
                       value="<?= \Tracelabs\Core\View::escape($old['name'] ?? '') ?>"
                       placeholder="Your full name"
                       minlength="2"
                       maxlength="80"
                       required>
            </div>

            <div style="margin-bottom: var(--sp-4);">
                <label for="reg_email" class="form-label-auth">Email Address</label>
                <input type="email"
                       class="form-control"
                       id="reg_email"
                       name="email"
                       value="<?= \Tracelabs\Core\View::escape($old['email'] ?? '') ?>"
                       placeholder="you@university.edu"
                       required>
            </div>

            <div style="margin-bottom: var(--sp-4);">
                <label for="reg_role" class="form-label-auth">Role</label>
                <select class="form-select" id="reg_role" name="role">
                    <?php
                    $selectedRole = $old['role'] ?? 'Investigator';
                    $roles = ['Investigator', 'Lead Examiner', 'Incident Responder', 'Threat Intel Analyst', 'Faculty Evaluator'];
                    foreach ($roles as $r):
                    ?>
                        <option value="<?= $r ?>" <?= $selectedRole === $r ? 'selected' : '' ?>><?= $r ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div style="margin-bottom: var(--sp-4);">
                <label for="reg_password" class="form-label-auth">Password</label>
                <div style="position: relative;">
                    <input type="password"
                           class="form-control"
                           id="reg_password"
                           name="password"
                           placeholder="Min 8 characters"
                           minlength="8"
                           required
                           autocomplete="new-password"
                           style="padding-right: 40px;">
                    <button type="button"
                            onclick="togglePassword('reg_password', 'regEyeIcon')"
                            style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; color: var(--ink-muted); padding: 0;"
                            title="Show/Hide password">
                        <i class="bi bi-eye" id="regEyeIcon"></i>
                    </button>
                </div>
            </div>

            <div style="margin-bottom: var(--sp-4);">
                <label for="reg_password_confirm" class="form-label-auth">Confirm Password</label>
                <input type="password"
                       class="form-control"
                       id="reg_password_confirm"
                       name="password_confirm"
                       placeholder="Re-enter password"
                       minlength="8"
                       required
                       autocomplete="new-password">
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: var(--sp-3);">
                Create Account <i class="bi bi-arrow-right ms-1"></i>
            </button>
        </form>
    </div>

    <div class="auth-footer-text">
        <i class="bi bi-shield-lock me-1"></i>SHA-256 Provenance &bull; Zero-Trust Session
    </div>
</div>

<script>
function switchAuthTab(mode) {
    const isReg = (mode === 'register');
    document.getElementById('panelLogin').style.display    = isReg ? 'none'  : 'block';
    document.getElementById('panelRegister').style.display = isReg ? 'block' : 'none';

    const tabLogin    = document.getElementById('tabLogin');
    const tabRegister = document.getElementById('tabRegister');

    const activeStyle = 'flex: 1; padding: 8px 12px; font-family: var(--font-mono); font-size: 13px; font-weight: 600; background: var(--bg-ruled); color: var(--ink-primary); border: none; cursor: pointer;';
    const inactiveStyle = 'flex: 1; padding: 8px 12px; font-family: var(--font-mono); font-size: 13px; font-weight: 400; background: var(--bg-sheet); color: var(--ink-secondary); border: none; cursor: pointer;';

    if (isReg) {
        tabLogin.setAttribute('style', inactiveStyle + ' border-right: 1px solid var(--rule-hairline);');
        tabRegister.setAttribute('style', activeStyle);
    } else {
        tabLogin.setAttribute('style', activeStyle + ' border-right: 1px solid var(--rule-hairline);');
        tabRegister.setAttribute('style', inactiveStyle);
    }
}

function togglePassword(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}
</script>