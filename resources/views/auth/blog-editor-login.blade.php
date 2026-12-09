<x-layouts.app>
    <x-slot:title>Blog Editor Login - AptiMedha</x-slot:title>
    <x-slot:noindex>true</x-slot:noindex>

    <div class="py-8 sm:py-16 bg-grid-pattern relative flex items-center justify-center min-h-[calc(100vh-14rem)]">
        <div class="mx-auto w-full max-w-md px-3 sm:px-6">
            <div class="bg-white rounded-3xl border border-gray-200/90 shadow-xl p-5 sm:p-8">

                {{-- Header --}}
                <div class="text-center mb-6">
                    <a href="{{ url('/') }}" class="inline-block mb-3">
                        <x-application-logo size="lg" />
                    </a>
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-teal-50 border border-teal-200 text-[11px] font-bold text-[#087F82] uppercase tracking-wider mb-2">
                        <i data-lucide="pen-tool" class="w-3.5 h-3.5"></i>
                        <span>Editorial Portal</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-[#153B70]">Blog Editor Sign In</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">Sign in to create, edit, and manage AptiMedha blog articles.</p>
                </div>

                @if (session('status'))
                    <div class="mb-4">
                        <x-alert type="success">{{ session('status') }}</x-alert>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4">
                        <x-alert type="warning">{{ session('error') }}</x-alert>
                    </div>
                @endif

                <form action="{{ route('blog-editor.login.submit') }}" method="POST" class="space-y-4">
                    @csrf

                    @if (isset($errors) && $errors->any())
                        <x-alert type="error">
                            <ul class="list-disc list-inside text-xs">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-alert>
                    @endif

                    <div>
                        <label for="email" class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-1.5">
                            Editor Email or Username
                        </label>
                        <input type="text"
                               name="email"
                               id="email"
                               value="{{ old('email') }}"
                               required
                               autofocus
                               placeholder="editor@aptimedha.com or username"
                               class="w-full px-4 py-3 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:ring-2 focus:ring-[#087F82]/20 focus:outline-none transition-colors min-h-[44px]">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-xs font-bold text-gray-700 uppercase tracking-wider">
                                Password
                            </label>
                            <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#087F82] hover:underline p-1">
                                Forgot password?
                            </a>
                        </div>
                        <div x-data="{ showPass: false }" class="relative">
                            <input :type="showPass ? 'text' : 'password'"
                                   name="password"
                                   id="password"
                                   required
                                   placeholder="Enter your password"
                                   class="w-full pl-4 pr-12 py-3 rounded-xl border border-gray-300 text-sm focus:border-[#087F82] focus:ring-2 focus:ring-[#087F82]/20 focus:outline-none transition-colors min-h-[44px]">
                            <button type="button"
                                    @click="showPass = !showPass"
                                    class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-400 hover:text-[#087F82] transition-colors p-2 min-w-[40px] min-h-[40px] flex items-center justify-center cursor-pointer"
                                    :title="showPass ? 'Hide password' : 'Show password'"
                                    aria-label="Toggle password visibility">
                                <i x-show="!showPass" data-lucide="eye" class="w-4 h-4"></i>
                                <i x-show="showPass" data-lucide="eye-off" class="w-4 h-4" x-cloak></i>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center gap-2 cursor-pointer py-1">
                            <input id="remember" name="remember" type="checkbox"
                                   class="h-4 w-4 rounded border-gray-300 text-[#087F82] focus:ring-[#087F82]">
                            <span class="text-xs text-gray-600 font-medium">Keep me signed in</span>
                        </label>
                    </div>

                    <button type="submit"
                            class="w-full py-3 px-4 rounded-xl bg-[#087F82] hover:bg-[#066668] text-white font-bold text-sm shadow-md transition-colors cursor-pointer mt-2 min-h-[46px] flex items-center justify-center gap-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        <span>Sign In to Blog Management</span>
                    </button>

                    <div class="text-center text-xs text-gray-500 pt-4 border-t border-gray-100">
                        Looking for student or admin login?
                        <a href="{{ route('login') }}" class="font-bold text-[#153B70] hover:underline">Standard Sign In</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
