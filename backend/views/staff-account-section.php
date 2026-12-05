<?php
/*
   "My Account" section, shared by both dashboards.
   Expects $me (the logged-in staff account) and e() from the page.
*/
$roleLabel = $me['role'] === 'admin' ? 'Administrator' : 'Hostel Manager';
?>
<div class="page-heading">
    <h1>My Account</h1>
    <p>Your staff account details and password.</p>
</div>

<div class="content-card profile-card">
    <div class="profile-avatar"><?= e(strtoupper(mb_substr($me['full_name'], 0, 1))) ?></div>
    <h2><?= e($me['full_name']) ?></h2>
    <p class="profile-description"><?= e($roleLabel) ?></p>

    <div class="profile-details">
        <div class="profile-detail">
            <span>Email Address</span>
            <strong><?= e($me['email']) ?></strong>
        </div>
        <div class="profile-detail">
            <span>Account Type</span>
            <strong><?= e($roleLabel) ?></strong>
        </div>
        <div class="profile-detail">
            <span>Account Created</span>
            <strong><?= e(date('j M Y', strtotime($me['created_at']))) ?></strong>
        </div>
        <div class="profile-detail">
            <span>Last Login</span>
            <strong><?= $me['last_login_at'] ? e(date('j M Y, g:i a', strtotime($me['last_login_at']))) : 'First login' ?></strong>
        </div>
    </div>
</div>

<div class="content-card account-form-card">
    <h2>Change Password</h2>
    <p>If an admin gave you a temporary password, change it here.</p>

    <form id="changePasswordForm">
        <label for="currentPassword">Current Password</label>
        <input type="password" id="currentPassword" autocomplete="current-password" required>

        <label for="newPassword">New Password</label>
        <input type="password" id="newPassword" autocomplete="new-password" maxlength="72" required>

        <label for="confirmNewPassword">Confirm New Password</label>
        <input type="password" id="confirmNewPassword" autocomplete="new-password" maxlength="72" required>

        <p class="password-hint">At least 8 characters, including uppercase, lowercase and a number.</p>

        <button type="submit" class="primary-button" id="changePasswordButton">Change Password</button>

        <p id="passwordMessage" class="form-message" role="status" aria-live="polite"></p>
    </form>
</div>
