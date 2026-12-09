{{--
    Read Aloud (Text-to-Speech) player using the browser's built-in Web Speech API (no paid service, no stored audio).
    Reads, in page order, the text inside every element marked with data-read-aloud.
    Images, code blocks, buttons and anything marked data-tts-skip are not read.
--}}
@once
<style>
    ::highlight(read-aloud) { background-color: #FDE68A; color: #153B70; }
    .read-aloud-active { background-color: #FEF3C7; border-radius: 0.375rem; box-shadow: 0 0 0 4px #FEF3C7; }
    html.dark ::highlight(read-aloud) { background-color: #854D0E; color: #FFFFFF; }
    html.dark .read-aloud-active { background-color: #422006; box-shadow: 0 0 0 4px #422006; }
</style>
<script>
    window.readAloudPlayer = function () {
        const synth = window.speechSynthesis;
        const BLOCKS = 'h1,h2,h3,h4,h5,h6,p,li,blockquote,td,th,dt,dd,figcaption,caption';
        const SKIP = 'script,style,noscript,pre,svg,button,select,textarea,[data-tts-skip],[aria-hidden="true"],[hidden]';
        const MAX_CHUNK = 220; // short utterances avoid Chrome cutting off long speech
        // Kept outside Alpine's reactive state: DOM ranges and voice objects break inside proxies.
        let chunks = [];
        let allVoices = [];
        let activeBlock = null;

        // Break the marked content into readable chunks, each mapped to a DOM Range for highlighting.
        function collect() {
            const groups = [];
            document.querySelectorAll('[data-read-aloud]').forEach((root) => {
                const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
                let group = null;
                for (let node = walker.nextNode(); node; node = walker.nextNode()) {
                    const parent = node.parentElement;
                    if (!parent || parent.closest(SKIP)) continue;
                    const nearest = parent.closest(BLOCKS);
                    const block = nearest && root.contains(nearest) ? nearest : root;
                    if (!group || group.block !== block) {
                        group = { block, nodes: [] };
                        groups.push(group);
                    }
                    group.nodes.push(node);
                }
            });

            const out = [];
            groups.forEach(({ block, nodes }) => {
                const text = nodes.map((n) => n.data).join('');
                const rangeFor = (start, end) => {
                    const range = document.createRange();
                    let offset = 0;
                    let startSet = false;
                    for (const n of nodes) {
                        const len = n.data.length;
                        if (!startSet && start <= offset + len) { range.setStart(n, start - offset); startSet = true; }
                        if (startSet && end <= offset + len) { range.setEnd(n, end - offset); break; }
                        offset += len;
                    }
                    return range;
                };
                // A sentence ends at . ! ? followed by whitespace and a non-digit, so "3.5" and "Rs. 250" stay together.
                const sentences = /\S[\s\S]*?(?:[.!?…]+["'”’)\]]*(?=\s+(?!\d)|\s*$)|$)/g;
                const pieces = [];
                for (const m of text.matchAll(sentences)) {
                    const start = m.index;
                    let pieceStart = start;
                    let pieceEnd = start;
                    for (const w of m[0].matchAll(/\S+/g)) {
                        const wEnd = start + w.index + w[0].length;
                        if (wEnd - pieceStart > MAX_CHUNK && pieceEnd > pieceStart) {
                            pieces.push([pieceStart, pieceEnd]);
                            pieceStart = start + w.index;
                        }
                        pieceEnd = wEnd;
                    }
                    pieces.push([pieceStart, pieceEnd]);
                }
                pieces.forEach(([start, end]) => {
                    out.push({ block, text: text.slice(start, end).replace(/\s+/g, ' ').trim(), range: rangeFor(start, end) });
                });
            });
            return out.filter((c) => /[\p{L}\p{N}]/u.test(c.text));
        }

        function clearHighlight() {
            if (window.CSS && CSS.highlights) CSS.highlights.delete('read-aloud');
            if (activeBlock) activeBlock.classList.remove('read-aloud-active');
            activeBlock = null;
        }

        function highlight(chunk) {
            const blockChanged = activeBlock !== chunk.block;
            if (window.CSS && CSS.highlights && window.Highlight) {
                // Sentence-level highlight without changing the article's HTML.
                CSS.highlights.set('read-aloud', new Highlight(chunk.range));
                activeBlock = chunk.block;
            } else if (blockChanged) {
                // Older browsers: highlight the whole paragraph instead.
                clearHighlight();
                activeBlock = chunk.block;
                activeBlock.classList.add('read-aloud-active');
            }
            if (blockChanged) {
                const r = chunk.block.getBoundingClientRect();
                if (r.top < 80 || r.bottom > window.innerHeight - 40) {
                    chunk.block.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }
        }

        return {
            supported: !!synth && 'SpeechSynthesisUtterance' in window,
            status: 'idle', // idle | playing | paused
            index: 0,
            total: 0,
            rate: ['0.75', '1', '1.25', '1.5'].includes(localStorage.getItem('readAloudRate')) ? localStorage.getItem('readAloudRate') : '1',
            voiceURI: localStorage.getItem('readAloudVoice') || '',
            voices: [],
            gen: 0,

            init() {
                if (!this.supported) return;
                const load = () => {
                    allVoices = synth.getVoices()
                        .slice()
                        .sort((a, b) => (/^en/i.test(b.lang) - /^en/i.test(a.lang)) || a.name.localeCompare(b.name));
                    this.voices = allVoices.map((v) => ({ uri: v.voiceURI, label: `${v.name} (${v.lang})` }));
                    if (!allVoices.some((v) => v.voiceURI === this.voiceURI)) {
                        const pref = allVoices.find((v) => /^en[-_]IN/i.test(v.lang))
                            || allVoices.find((v) => /^en/i.test(v.lang))
                            || allVoices.find((v) => v.default);
                        this.voiceURI = pref ? pref.voiceURI : '';
                    }
                };
                load();
                synth.addEventListener ? synth.addEventListener('voiceschanged', load) : (synth.onvoiceschanged = load);
                // Browsers keep speaking after navigation unless cancelled.
                window.addEventListener('pagehide', () => synth.cancel());
            },

            get progress() {
                return this.total ? Math.round((this.index / this.total) * 100) : 0;
            },

            speakFrom(i) {
                const gen = ++this.gen;
                if (synth.speaking || synth.pending) synth.cancel();
                if (i >= chunks.length) { this.stop(); return; }
                this.index = i;
                const chunk = chunks[i];
                highlight(chunk);
                const u = new SpeechSynthesisUtterance(chunk.text);
                u.rate = parseFloat(this.rate);
                const voice = allVoices.find((v) => v.voiceURI === this.voiceURI);
                if (voice) { u.voice = voice; u.lang = voice.lang; } else { u.lang = document.documentElement.lang || 'en'; }
                const next = () => { if (gen === this.gen && this.status === 'playing') this.speakFrom(i + 1); };
                u.onend = next;
                // Errors from our own cancel() are expected; any other error (no audio, blocked) stops cleanly.
                u.onerror = (e) => { if (gen === this.gen && e.error !== 'interrupted' && e.error !== 'canceled') this.stop(); };
                synth.speak(u);
            },

            play() {
                chunks = collect();
                this.total = chunks.length;
                if (!this.total) return;
                this.status = 'playing';
                this.speakFrom(0);
            },

            // Pause/resume via cancel + restart of the current sentence: synth.pause() is unreliable on Android and some Chrome voices.
            pause() {
                this.status = 'paused';
                this.gen++;
                synth.cancel();
            },

            resume() {
                this.status = 'playing';
                this.speakFrom(this.index);
            },

            stop() {
                this.status = 'idle';
                this.gen++;
                synth.cancel();
                this.index = 0;
                clearHighlight();
            },

            settingsChanged() {
                localStorage.setItem('readAloudRate', this.rate);
                localStorage.setItem('readAloudVoice', this.voiceURI);
                if (this.status === 'playing') this.speakFrom(this.index);
            },
        };
    };
</script>
@endonce

<div x-data="readAloudPlayer()" x-show="supported" x-cloak data-tts-skip
     {{ $attributes->merge(['class' => 'rounded-2xl border border-gray-200/90 bg-white shadow-2xs p-4 sm:p-5']) }}>
    <div class="flex flex-col sm:flex-row sm:items-center gap-3 sm:gap-4">
        <div class="flex items-center gap-2">
            <button type="button" x-show="status === 'idle'" @click="play()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#087F82] hover:bg-[#066668] text-white text-sm font-bold transition-colors cursor-pointer">
                <i data-lucide="volume-2" class="w-4 h-4"></i> Read Aloud
            </button>
            <button type="button" x-show="status === 'playing'" @click="pause()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#153B70] hover:bg-[#0e2a52] text-white text-sm font-bold transition-colors cursor-pointer">
                <i data-lucide="pause" class="w-4 h-4"></i> Pause
            </button>
            <button type="button" x-show="status === 'paused'" @click="resume()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#087F82] hover:bg-[#066668] text-white text-sm font-bold transition-colors cursor-pointer">
                <i data-lucide="play" class="w-4 h-4"></i> Resume
            </button>
            <button type="button" x-show="status !== 'idle'" @click="stop()"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-gray-300 text-[#243247] hover:bg-gray-50 text-sm font-bold transition-colors cursor-pointer">
                <i data-lucide="square" class="w-4 h-4"></i> Stop
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-3 sm:ml-auto">
            <label class="flex items-center gap-1.5 text-xs font-semibold text-gray-600">
                Speed
                <select x-model="rate" @change="settingsChanged()" aria-label="Reading speed"
                        class="px-2 py-1.5 rounded-lg border border-gray-300 bg-white text-xs text-[#243247] focus:border-[#087F82] focus:outline-none">
                    <option value="0.75">0.75x</option>
                    <option value="1">1x</option>
                    <option value="1.25">1.25x</option>
                    <option value="1.5">1.5x</option>
                </select>
            </label>
            <label x-show="voices.length > 0" class="flex items-center gap-1.5 text-xs font-semibold text-gray-600 min-w-0">
                Voice
                <select x-model="voiceURI" @change="settingsChanged()" aria-label="Voice"
                        class="max-w-[12rem] sm:max-w-[16rem] px-2 py-1.5 rounded-lg border border-gray-300 bg-white text-xs text-[#243247] focus:border-[#087F82] focus:outline-none">
                    <template x-for="v in voices" :key="v.uri">
                        <option :value="v.uri" x-text="v.label" :selected="v.uri === voiceURI"></option>
                    </template>
                </select>
            </label>
        </div>
    </div>

    <div class="mt-3 flex items-center gap-3" x-show="status !== 'idle'">
        <div class="h-1.5 flex-1 rounded-full bg-gray-100 overflow-hidden">
            <div class="h-full bg-[#087F82] transition-all duration-300" :style="`width: ${progress}%`"></div>
        </div>
        <span class="text-[11px] font-semibold text-gray-500" aria-live="polite"
              x-text="status === 'paused' ? 'Paused' : 'Reading ' + (index + 1) + ' of ' + total"></span>
    </div>
    <p class="mt-2 text-[11px] text-gray-400" x-show="status === 'idle'">Listen to this article. Uses your browser's built-in voices.</p>
</div>
