<x-layouts.app>
    <x-slot:title>Login - AptiMedha</x-slot:title>
    <x-slot:noindex>true</x-slot:noindex>

    <div class="py-8 sm:py-16 bg-grid-pattern relative flex items-center justify-center min-h-[calc(100vh-14rem)]">
        <div class="mx-auto w-full max-w-md px-3 sm:px-6">
            <div class="bg-white rounded-3xl border border-gray-200/90 shadow-xl p-5 sm:p-8">
                
                {{-- Card Header with Logo --}}
                <div class="text-center mb-6">
                    <a href="{{ url('/') }}" class="inline-block mb-3">
                        <x-application-logo size="lg" />
                    </a>
                    <h2 class="text-xl sm:text-2xl font-extrabold text-[#153B70]">Welcome Back</h2>
                    <p class="text-xs sm:text-sm text-gray-500 mt-1">Sign in to track your MCQ practice, bookmarks, and discussions.</p>
                </div>

                {{-- Status and Error Notifications --}}
                @if (session('status'))
                    <div class="mb-4">
                        <x-alert type="success">
                            {{ session('status') }}
                        </x-alert>
                    </div>
                @endif

                @if (session('error'))
                    <div class="mb-4">
                        <x-alert type="warning">
                            {{ session('error') }}
                        </x-alert>
                    </div>
                @endif

                {{-- Social Google Sign-in from SRS --}}
                <div class="mb-5">
                    <a href="{{ route('auth.google') }}" class="w-full flex items-center justify-center gap-3 py-2.5 px-4 rounded-xl border border-gray-300 hover:bg-gray-50 text-sm font-semibold text-[#243247] transition-colors shadow-2xs">
                        <svg class="w-4 h-4" viewBox="0 0 24 24">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </a>

                    <div class="relative my-5">
                        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-200"></div></div>
                        <div class="relative flex justify-center text-xs uppercase"><span class="bg-white px-2 text-gray-400 font-semibold">Or continue with email / username</span></div>
                    </div>
                </div>

                {{-- Login Form --}}
                <form action="{{ route('login') }}" method="POST" class="space-y-4">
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
                            Email Address or Username
                        </label>
                        <input type="text"
                               name="email"
                               id="email"
                               value="{{ old('email') }}"
                               required
                               placeholder="you@example.com or username"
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
                            class="w-full py-3 px-4 rounded-xl bg-[#153B70] hover:bg-[#0e2a52] text-white font-bold text-sm shadow-md transition-colors cursor-pointer mt-2 min-h-[46px] flex items-center justify-center">
                        Sign In to AptiMedha
                    </button>

                    <div class="text-center text-xs text-gray-500 pt-4 border-t border-gray-100 space-y-2">
                        <div>
                            Don't have an account yet?
                            <a href="{{ route('register') }}" class="font-bold text-[#087F82] hover:underline">Create free account</a>
                        </div>
                        <div>
                            <a href="{{ route('blog-editor.login') }}" class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#153B70] hover:text-[#087F82] hover:underline">
                                <i data-lucide="pen-tool" class="w-3 h-3"></i>
                                <span>Blog Editor Portal Login</span>
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
