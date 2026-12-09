<x-layouts.admin>
    <x-slot:title>Change Admin Password - AptiMedha Admin</x-slot:title>
    <x-slot:header>Admin Password Management</x-slot:header>

    <div class="space-y-6 max-w-xl">
        <div class="flex items-center justify-between">
            <a href="{{ route('admin.users.index') }}" class="text-xs font-bold text-[#153B70] hover:underline flex items-center">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i> Back to User Management
            </a>
            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-purple-100 text-purple-800">Administrator Security</span>
        </div>

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                <ul class="list-disc list-inside space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-6 sm:p-8 space-y-5">
            <div class="flex items-start gap-3 pb-4 border-b border-gray-100">
                <div class="w-10 h-10 rounded-xl bg-[#153B70]/10 text-[#153B70] flex items-center justify-center shrink-0">
                    <i data-lucide="shield-check" class="w-5 h-5"></i>
                </div>
                <div>
                    <h2 class="text-base font-bold text-[#153B70]">Update Administrator Login Password</h2>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Signed in as <strong>{{ $admin->email }}</strong>. Verify your current password before setting a new password.
                    </p>
                </div>
            </div>

            <form action="{{ route('admin.users.password.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Current Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password"
                           id="current_password"
                           name="current_password"
                           required
                           autocomplete="current-password"
                           placeholder="Enter your current password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                </div>

                <div>
                    <label for="password" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        New Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password"
                           id="password"
                           name="password"
                           required
                           autocomplete="new-password"
                           placeholder="Minimum 8 characters (include letters & numbers)"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                    <p class="text-[11px] text-gray-400 mt-1">Must be at least 8 characters, include both letters and numbers, and differ from your current password.</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                        Confirm New Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password"
                           id="password_confirmation"
                           name="password_confirmation"
                           required
                           autocomplete="new-password"
                           placeholder="Re-enter your new password"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-300 text-xs font-semibold text-gray-600 hover:bg-gray-50">
                        Cancel
                    </a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#153B70] hover:bg-[#0e2a52] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                        Update Password
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.admin>
