<x-layouts.admin>
    <x-slot:title>Create User Account - AptiMedha Admin</x-slot:title>
    <x-slot:header>Create User / Blog Editor Account</x-slot:header>

    <div class="space-y-6 max-w-2xl" x-data="{ role: '{{ old('role', 'blog_editor') }}' }">
        <div class="flex items-center justify-between">
            <a href="{{ route('admin.users.index') }}" class="text-xs font-bold text-[#153B70] hover:underline flex items-center">
                <i data-lucide="arrow-left" class="w-4 h-4 mr-1"></i> Back to All Users
            </a>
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

        <div class="bg-white rounded-2xl border border-gray-200/90 shadow-xs p-6 sm:p-8">
            <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-5">
                @csrf

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Full Name <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Username <span class="text-rose-500">*</span></label>
                        <input type="text" name="username" value="{{ old('username') }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Email Address <span class="text-rose-500">*</span></label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Password <span class="text-rose-500">*</span></label>
                        <input type="password" name="password" required placeholder="Min 8 chars (letters + numbers)" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Confirm Password <span class="text-rose-500">*</span></label>
                        <input type="password" name="password_confirmation" required class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">Platform Role <span class="text-rose-500">*</span></label>
                    <select name="role" x-model="role" class="w-full px-3.5 py-2.5 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:outline-none">
                        <option value="blog_editor">Blog Editor (Blog Management Only)</option>
                        <option value="user">Student / Standard Learner</option>
                        <option value="admin">System Administrator</option>
                    </select>
                </div>

                <div x-show="role === 'blog_editor'" class="p-4 rounded-xl bg-teal-50/60 border border-teal-200 space-y-2">
                    <label class="block text-xs font-bold text-[#153B70] uppercase tracking-wider">Blog Editor Publishing Workflow</label>
                    <input type="hidden" name="requires_blog_approval" value="0">
                    <label class="flex items-start gap-2.5 cursor-pointer">
                        <input type="checkbox" name="requires_blog_approval" value="1" {{ old('requires_blog_approval', '1') ? 'checked' : '' }} class="mt-0.5 w-4 h-4 rounded border-gray-300 text-[#087F82] focus:ring-[#087F82]">
                        <span class="text-xs text-gray-700 leading-relaxed">
                            <strong class="text-[#153B70]">Require Administrator Approval before Publishing</strong><br>
                            Checked (Approval Required): Editor can save drafts and submit articles, but admin review is required to publish.<br>
                            Unchecked (Approval Not Required): Editor can publish articles directly.
                        </span>
                    </label>
                </div>

                <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('admin.users.index') }}" class="px-5 py-2.5 rounded-xl border border-gray-300 text-xs font-semibold text-gray-600 hover:bg-gray-50">Cancel</a>
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#087F82] hover:bg-[#066668] text-white text-xs font-bold shadow-xs transition-colors cursor-pointer">
                        Create Account
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-layouts.admin>
