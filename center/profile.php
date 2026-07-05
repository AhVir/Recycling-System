<?php 
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/profile-manager.php';
require_once __DIR__ . '/../includes/schema-migration.php';

requireRole('center');
$pageTitle = 'My Profile';
$role = 'center';

ensureProfileSchema(getDbConnection());
$db = getDbConnection();
$manager = new ProfileManager($db);
$userId = (int)$_SESSION['user_id'];

// Get user profile
$profile = $manager->getUserProfile($userId);
$stats = $manager->getCenterStats($userId);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/center-sidebar.php';
?>

<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900">My Profile</h1>
        <p class="text-sm text-slate-500">Manage your account and settings</p>
    </div>

    <!-- Profile Status Alert -->
    <div id="alertContainer"></div>

    <div class="grid gap-4 md:grid-cols-2">
        <!-- Account Information Card -->
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-semibold text-slate-900">Account Information</h2>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Role</label>
                    <p class="mt-1 text-sm text-slate-600">RECYCLING CENTER</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Center Name</label>
                    <p class="mt-1 text-sm text-slate-600"><?php echo htmlspecialchars($profile['organization_name'] ?? $profile['name'] ?? 'N/A'); ?></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Manager Email</label>
                    <p class="mt-1 text-sm text-slate-600"><?php echo htmlspecialchars($profile['email'] ?? 'N/A'); ?></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Phone</label>
                    <p class="mt-1 text-sm text-slate-600"><?php echo htmlspecialchars($profile['phone'] ?? 'Not provided'); ?></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Address</label>
                    <p class="mt-1 text-sm text-slate-600"><?php echo htmlspecialchars($profile['address'] ?? 'Not provided'); ?></p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Member Since</label>
                    <p class="mt-1 text-sm text-slate-600"><?php echo date('M d, Y', strtotime($profile['created_at'])); ?></p>
                </div>
                <button onclick="openEditProfileModal()" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 border border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50">
                    Edit Profile
                </button>
            </div>
        </div>

        <!-- Statistics Card -->
        <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
            <div class="space-y-4 p-6">
                <h2 class="text-lg font-semibold text-slate-900">Recycling Stats</h2>
                
                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-lg bg-emerald-50 p-4">
                        <p class="text-xs font-medium text-slate-600">Intake Records</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700"><?php echo $stats['total_intake_records']; ?></p>
                    </div>
                    <div class="rounded-lg bg-emerald-50 p-4">
                        <p class="text-xs font-medium text-slate-600">Processed Records</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700"><?php echo $stats['processed_records']; ?></p>
                    </div>
                    <div class="rounded-lg bg-emerald-50 p-4">
                        <p class="text-xs font-medium text-slate-600">Total Weight (kg)</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700"><?php echo number_format($stats['total_recycled_weight'], 1); ?></p>
                    </div>
                    <div class="rounded-lg bg-emerald-50 p-4">
                        <p class="text-xs font-medium text-slate-600">Est. Value</p>
                        <p class="mt-1 text-2xl font-bold text-emerald-700">৳<?php echo number_format($stats['estimated_value'], 0); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Security Section -->
    <div class="rounded-2xl border border-emerald-100 bg-white/90 p-5 shadow-sm">
        <div class="space-y-4 p-6">
            <h2 class="text-lg font-semibold text-slate-900">Security</h2>
            <p class="text-sm text-slate-600">Change your password to keep your account secure.</p>
            <button onclick="openChangePasswordModal()" class="inline-flex items-center justify-center rounded-xl px-4 py-2 text-sm font-semibold transition-all focus:outline-none focus:ring-2 focus:ring-emerald-500 disabled:cursor-not-allowed disabled:opacity-60 border border-emerald-200 bg-white text-emerald-700 hover:bg-emerald-50">
                Change Password
            </button>
        </div>
    </div>
</div>

<!-- Edit Profile Modal -->
<div id="editProfileModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 p-4">
  <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-lg">
    <h3 class="text-xl font-semibold text-slate-900">Edit Profile</h3>
    
    <form id="editProfileForm" class="mt-6 space-y-4">
      <div>
        <label class="block text-sm font-medium text-slate-700">Center Name</label>
        <input type="text" name="name" id="profileName" value="<?php echo htmlspecialchars($profile['organization_name'] ?? $profile['name'] ?? ''); ?>" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100" required>
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700">Email</label>
        <input type="email" name="email" id="profileEmail" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700">Phone</label>
        <input type="tel" name="phone" id="profilePhone" value="<?php echo htmlspecialchars($profile['phone'] ?? ''); ?>" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100">
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700">Address</label>
        <textarea name="address" id="profileAddress" rows="3" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100"><?php echo htmlspecialchars($profile['address'] ?? ''); ?></textarea>
      </div>

      <div class="flex gap-3 pt-4">
        <button type="button" onclick="closeEditProfileModal()" class="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition-all hover:bg-slate-50">Cancel</button>
        <button type="submit" class="flex-1 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition-all hover:bg-emerald-700">Save Changes</button>
      </div>
    </form>
  </div>
</div>

<!-- Change Password Modal -->
<div id="changePasswordModal" class="fixed inset-0 z-50 hidden flex items-center justify-center bg-black/50 p-4">
  <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-lg">
    <h3 class="text-xl font-semibold text-slate-900">Change Password</h3>
    
    <form id="changePasswordForm" class="mt-6 space-y-4">
      <div>
        <label class="block text-sm font-medium text-slate-700">Current Password</label>
        <input type="password" name="current_password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100" required>
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700">New Password</label>
        <input type="password" name="new_password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100" required>
      </div>

      <div>
        <label class="block text-sm font-medium text-slate-700">Confirm Password</label>
        <input type="password" name="confirm_password" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-100" required>
      </div>

      <div class="flex gap-3 pt-4">
        <button type="button" onclick="closeChangePasswordModal()" class="flex-1 rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 transition-all hover:bg-slate-50">Cancel</button>
        <button type="submit" class="flex-1 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition-all hover:bg-emerald-700">Update Password</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditProfileModal() {
  document.getElementById('editProfileModal').classList.remove('hidden');
}

function closeEditProfileModal() {
  document.getElementById('editProfileModal').classList.add('hidden');
}

function openChangePasswordModal() {
  document.getElementById('changePasswordModal').classList.remove('hidden');
}

function closeChangePasswordModal() {
  document.getElementById('changePasswordModal').classList.add('hidden');
}

function showAlert(message, type = 'success') {
  const alertContainer = document.getElementById('alertContainer');
  const alertClass = type === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800';
  
  const alert = document.createElement('div');
  alert.className = `rounded-lg border p-4 ${alertClass}`;
  alert.innerHTML = `
    <p class="text-sm font-medium">${message}</p>
  `;
  
  alertContainer.innerHTML = '';
  alertContainer.appendChild(alert);
  
  setTimeout(() => {
    alert.remove();
  }, 5000);
}

document.getElementById('editProfileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  
  const formData = new FormData();
  formData.append('action', 'update-profile');
  formData.append('name', document.getElementById('profileName').value);
  formData.append('email', document.getElementById('profileEmail').value);
  formData.append('phone', document.getElementById('profilePhone').value);
  formData.append('address', document.getElementById('profileAddress').value);
  
  try {
    const response = await fetch('/api/profile-api.php', {
      method: 'POST',
      body: formData
    });
    
    const result = await response.json();
    
    if (result.success) {
      showAlert('Profile updated successfully!', 'success');
      closeEditProfileModal();
      setTimeout(() => location.reload(), 1500);
    } else {
      showAlert(result.message || 'Failed to update profile', 'error');
    }
  } catch (error) {
    showAlert('An error occurred', 'error');
  }
});

document.getElementById('changePasswordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  
  const formData = new FormData();
  formData.append('action', 'change-password');
  formData.append('current_password', e.target.querySelector('[name="current_password"]').value);
  formData.append('new_password', e.target.querySelector('[name="new_password"]').value);
  formData.append('confirm_password', e.target.querySelector('[name="confirm_password"]').value);
  
  try {
    const response = await fetch('/api/profile-api.php', {
      method: 'POST',
      body: formData
    });
    
    const result = await response.json();
    
    if (result.success) {
      showAlert('Password changed successfully!', 'success');
      closeChangePasswordModal();
      document.getElementById('changePasswordForm').reset();
    } else {
      showAlert(result.message || 'Failed to change password', 'error');
    }
  } catch (error) {
    showAlert('An error occurred', 'error');
  }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
