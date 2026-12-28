<?php
$activeMode = ($mode ?? 'login') === 'register' ? 'register' : 'login';
$old = $old ?? [];
?>
<div class="tl-auth-card">
    <div class="text-center mb-3">
        <div class="d-inline-flex align-items-center justify-content-center mb-2">
            <svg width="40" height="40" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                <rect width="64" height="64" rx="14" fill="var(--bg-surface-subtle)" stroke="var(--glass-border-strong)" stroke-width="2"/>
                <path d="M 32 16 A 16 16 0 1 1 16 32" stroke="var(--accent-primary)" stroke-width="4" stroke-linecap="round"/>
                <circle cx="32" cy="32" r="5" fill="var(--accent-primary)"/>
                <line x1="32" y1="32" x2="46" y2="18" stroke="var(--accent-primary)" stroke-width="3" stroke-linecap="round"/>
            </svg>
        </div>
        <div class="d-flex align-items-center justify-content-center gap-2 mb-1">
            <h1 class="h5 fw-bold font-mono mb-0" style="letter-spacing: 0.08em;">TRACELAB</h1>
            <span class="tl-badge tl-badge-info">v1.0</span>
        </div>
        <p class="text-secondary small mb-0" style="font-size: 0.8rem;">Digital Forensics &amp; Activity Investigation Platform</p>
    </div>

    <div class="tl-auth-tabs <?= $activeMode === 'register' ? 'is-register' : '' ?>" id="authTabs" role="tablist" aria-label="Authentication Mode">
        <button type="button"
                id="tabLogin"
                role="tab"
                aria-controls="panelLogin"
                tabindex="<?= $activeMode === 'login' ? '0' : '-1' ?>"
                aria-selected="<?= $activeMode === 'login' ? 'true' : 'false' ?>"
                class="tl-auth-tab <?= $activeMode === 'login' ? 'active' : '' ?>"
                onclick="switchAuthTab('login')">
            <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i>Sign In
        </button>
        <button type="button"
                id="tabRegister"
                role="tab"
                aria-controls="panelRegister"
                tabindex="<?= $activeMode === 'register' ? '0' : '-1' ?>"
                aria-selected="<?= $activeMode === 'register' ? 'true' : 'false' ?>"
                class="tl-auth-tab <?= $activeMode === 'register' ? 'active' : '' ?>"
                onclick="switchAuthTab('register')">
            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>Sign Up
        </button>
    </div>

    <div class="tl-auth-panels" id="authPanels">
    <!-- SIGN IN PANEL -->
    <div id="panelLogin" class="tl-auth-panel is-inactive-left <?= $activeMode === 'login' ? 'is-active' : '' ?>" role="tabpanel" aria-labelledby="tabLogin" aria-hidden="<?= $activeMode === 'login' ? 'false' : 'true' ?>" <?= $activeMode === 'login' ? '' : 'inert' ?>>
        <?php if (!empty($error)): ?>
            <div class="tl-callout tl-callout-danger mb-3" role="alert">
                <i class="bi bi-exclamation-circle-fill text-danger" aria-hidden="true"></i>
                <span class="small"><?= \Tracelabs\Core\View::escape($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="/login" method="POST" autocomplete="off">
            <?= \Tracelabs\Core\Security::csrfField() ?>
            <?php if (!empty($next)): ?>
                <input type="hidden" name="next" value="<?= \Tracelabs\Core\View::escape($next) ?>">
            <?php endif; ?>

            <div class="mb-3">
                <label for="email" class="form-label-mono">Email address</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person-badge" aria-hidden="true"></i></span>
                    <input type="<?= \Tracelabs\Models\User::demoAccountsEnabled() ? 'text' : 'email' ?>"
                           class="form-control"
                           id="email"
                           name="email"
                           value="<?= \Tracelabs\Core\View::escape($old['email'] ?? ($_POST['email'] ?? '')) ?>"
                           placeholder="analyst@organization.com"
                           required
                           autocomplete="username">
                </div>
            </div>

            <div class="mb-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <label for="password" class="form-label-mono mb-0">Password</label>
                    <span class="text-muted font-mono" style="font-size: 0.7rem;">Case sensitive</span>
                </div>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-key" aria-hidden="true"></i></span>
                    <input type="password"
                           class="form-control"
                           id="password"
                           name="password"
                           placeholder="Enter password..."
                           required
                           autocomplete="current-password">
                    <button type="button"
                            class="btn btn-outline-secondary"
                            onclick="togglePassword('password', 'eyeIcon')"
                            aria-label="Show or hide password"
                            title="Show/Hide Password">
                        <i class="bi bi-eye" id="eyeIcon" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <a href="/inquire?help=access" class="small text-info">Need help signing in?</a>
                <span class="tl-badge">
                    <i class="bi bi-shield-check text-success" aria-hidden="true"></i>Private workspace
                </span>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">
                <span>Unlock Investigation Desk</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>
    </div>

    <!-- SIGN UP PANEL -->
    <div id="panelRegister" class="tl-auth-panel is-inactive-right <?= $activeMode === 'register' ? 'is-active' : '' ?>" role="tabpanel" aria-labelledby="tabRegister" aria-hidden="<?= $activeMode === 'register' ? 'false' : 'true' ?>" <?= $activeMode === 'register' ? '' : 'inert' ?>>
        <?php if (!empty($registerError)): ?>
            <div class="tl-callout tl-callout-danger mb-3" role="alert">
                <i class="bi bi-exclamation-circle-fill text-danger" aria-hidden="true"></i>
                <span class="small"><?= \Tracelabs\Core\View::escape($registerError) ?></span>
            </div>
        <?php endif; ?>

        <div class="tl-callout tl-callout-info mb-3 py-2 px-3 align-items-center" style="font-size: 0.78rem;">
            <i class="bi bi-shield-plus text-info flex-shrink-0" aria-hidden="true"></i>
            <span class="text-secondary">Create your account. Investigators start cases; specialists work on assigned cases.</span>
        </div>

        <form action="/register" method="POST" autocomplete="off">
            <?= \Tracelabs\Core\Security::csrfField() ?>

            <div class="mb-2">
                <label for="reg_name" class="form-label-mono">Name / Badge Alias</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
                    <input type="text"
                           class="form-control"
                           id="reg_name"
                           name="name"
                           value="<?= \Tracelabs\Core\View::escape($old['name'] ?? '') ?>"
                           placeholder="e.g. Det. Jordan Hayes"
                           minlength="2"
                           maxlength="80"
                           required>
                </div>
            </div>

            <div class="mb-2">
                <label for="reg_email" class="form-label-mono">Email Address</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-envelope-at" aria-hidden="true"></i></span>
                    <input type="email"
                           class="form-control"
                           id="reg_email" maxlength="128"
                           name="email"
                           value="<?= \Tracelabs\Core\View::escape($old['email'] ?? '') ?>"
                           placeholder="you@university.edu"
                           required>
                </div>
            </div>

            <div class="mb-2">
                <label for="reg_role" class="form-label-mono">Workspace role</label>
                <select class="form-select form-select-sm font-mono" id="reg_role" name="role">
                    <?php
                    $selectedRole = $old['role'] ?? 'Investigator';
                    $roles = \Tracelabs\Services\RoleProfile::PUBLIC_ROLES;
                    foreach ($roles as $r):
                    ?>
                        <option value="<?= $r ?>" <?= $selectedRole === $r ? 'selected' : '' ?>><?= $r ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="auth-role-hint">Choose the workspace that best fits your investigation.</p>
                <details class="auth-role-guide" id="roleGuide">
                    <summary><span><i class="bi bi-info-circle" aria-hidden="true"></i> Compare the four roles</span><i class="bi bi-chevron-down auth-role-chevron" aria-hidden="true"></i></summary>
                    <div class="auth-role-list">
                        <?php foreach ($roles as $r):
                            $scope=\Tracelabs\Services\RoleProfile::operationalScope($r);
                            $profile=\Tracelabs\Services\RoleProfile::forRole($r);
                            $icon=$profile['badge_icon'];
                        ?>
                        <article class="auth-role-item">
                            <div class="auth-role-icon" aria-hidden="true"><i class="bi <?= \Tracelabs\Core\View::escape($icon) ?>"></i></div>
                            <div class="auth-role-copy">
                                <h3><?= \Tracelabs\Core\View::escape($r) ?></h3>
                                <p><?= \Tracelabs\Core\View::escape($scope['summary']) ?></p>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label for="reg_password" class="form-label-mono">Password</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-key" aria-hidden="true"></i></span>
                        <input type="password"
                               class="form-control"
                               id="reg_password"
                               name="password"
                               placeholder="8+ chars, max 72 bytes"
                               minlength="8"
                               required
                               autocomplete="new-password">
                        <button type="button"
                                class="btn btn-outline-secondary btn-sm"
                                style="border-color: var(--glass-border-strong);"
                                onclick="togglePassword('reg_password', 'regEyeIcon', 'reg_password_confirm')"
                                aria-label="Show or hide password"
                                title="Show/Hide Password">
                            <i class="bi bi-eye" id="regEyeIcon" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="col-sm-6">
                    <label for="reg_password_confirm" class="form-label-mono">Confirm password</label>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text"><i class="bi bi-shield-lock" aria-hidden="true"></i></span>
                        <input type="password"
                               class="form-control"
                               id="reg_password_confirm"
                               name="password_confirm"
                               placeholder="Re-enter password..."
                               minlength="8"
                               required
                               autocomplete="new-password">
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2">
                <span>Create My Account</span>
                <i class="bi bi-arrow-right" aria-hidden="true"></i>
            </button>
        </form>
    </div>
    </div>

    <div class="text-center pt-2 mt-3 border-top" style="border-color: var(--glass-border) !important;">
        <span class="text-muted font-mono" style="font-size: 0.7rem;">
            <i class="bi bi-shield-lock text-info me-1" aria-hidden="true"></i>SHA-256 Provenance &bull; Isolated Workspaces
        </span>
    </div>
</div>

<script>
function switchAuthTab(mode) {
    const isReg = mode === 'register';
    const tabs = document.getElementById('authTabs');
    if (tabs.classList.contains('is-register') === isReg) return;

    const panelLogin = document.getElementById('panelLogin');
    const panelRegister = document.getElementById('panelRegister');
    const tabLogin = document.getElementById('tabLogin');
    const tabRegister = document.getElementById('tabRegister');
    const selectedTab = isReg ? tabRegister : tabLogin;
    const outgoing = isReg ? panelLogin : panelRegister;

    // Move focus before making a previously focused form inert (e.g. Safari).
    if (outgoing.contains(document.activeElement) || tabs.contains(document.activeElement)) {
        selectedTab.focus({preventScroll: true});
    }

    // Change natural form height once, then animate only the incoming panel
    // and tab thumb. No forced layout reads, resize handler, or timers.
    document.getElementById('authPanels').classList.add('has-switched');
    tabs.classList.toggle('is-register', isReg);
    for (const [panel, tab, active] of [
        [panelLogin, tabLogin, !isReg],
        [panelRegister, tabRegister, isReg]
    ]) {
        panel.classList.toggle('is-active', active);
        panel.inert = !active;
        panel.setAttribute('aria-hidden', String(!active));
        tab.classList.toggle('active', active);
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
    }
}

document.getElementById('authTabs').addEventListener('keydown', function (event) {
    if (!event.target.matches('[role="tab"]')) return;
    if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const isReg = event.key === 'End' || (event.key !== 'Home' && event.target.id === 'tabLogin');
    switchAuthTab(isReg ? 'register' : 'login');
    document.getElementById(isReg ? 'tabRegister' : 'tabLogin').focus({preventScroll: true});
});

function togglePassword(inputId, iconId, extraInputId) {
    const input = document.getElementById(inputId);
    const extra = extraInputId ? document.getElementById(extraInputId) : null;
    const icon = document.getElementById(iconId);
    const reveal = (input.type === 'password');
    const nextType = reveal ? 'text' : 'password';

    input.type = nextType;
    if (extra) extra.type = nextType;

    icon.classList.toggle('bi-eye', !reveal);
    icon.classList.toggle('bi-eye-slash', reveal);
}
</script>
