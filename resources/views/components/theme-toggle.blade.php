{{-- Dark/Light mode toggle. The saved choice is applied in each layout's <head> before first paint. --}}
<button type="button"
        x-data="{ dark: document.documentElement.classList.contains('dark') }"
        @click="dark = !dark; document.documentElement.classList.toggle('dark', dark); try { localStorage.setItem('theme', dark ? 'dark' : 'light'); } catch (e) {}"
        :aria-pressed="dark.toString()"
        :title="dark ? 'Switch to light mode' : 'Switch to dark mode'"
        aria-label="Toggle dark mode"
        {{ $attributes->merge(['class' => 'min-w-[40px] min-h-[40px] p-2 rounded-full transition-colors cursor-pointer flex items-center justify-center']) }}>
    <span x-show="!dark"><i data-lucide="moon" class="w-5 h-5"></i></span>
    <span x-show="dark" x-cloak><i data-lucide="sun" class="w-5 h-5"></i></span>
</button>
