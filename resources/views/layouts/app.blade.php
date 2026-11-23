<!DOCTYPE html>
<html lang="en" class="h-full modern-app bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'RoL d20' }} | RoL d20 Role-Playing System</title>
    
    <!-- Google Fonts for High-Fantasy Typography -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700;800;900&family=Cinzel+Decorative:wght@700&family=Marcellus&display=swap" rel="stylesheet">

    <!-- Compiled Tailwind CSS & Site Styling -->
    <link rel="stylesheet" href="/styles/tailwind.min.css?v={{ file_exists(public_path('styles/tailwind.min.css')) ? filemtime(public_path('styles/tailwind.min.css')) : '1.0' }}">
    <link rel="stylesheet" href="/styles/Site.css?v={{ file_exists(public_path('styles/Site.css')) ? filemtime(public_path('styles/Site.css')) : '1.0' }}">
    <!-- Favicon & Browser Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="shortcut icon" href="/favicon.ico">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">

    <!-- Local Alpine.js -->
    <script defer src="/js/alpine.min.js"></script>
</head>
<body class="h-full flex flex-col bg-slate-950 text-slate-900" x-data="{
    mobileMenuOpen: false,
    sidebarCollapsed: false,
    searchOpen: false,
    searchQuery: '',
    searchResults: [],
    searchLoading: false,
    async performQuickSearch() {
        if (this.searchQuery.length < 2) {
            this.searchResults = [];
            return;
        }
        this.searchLoading = true;
        try {
            const res = await fetch('{{ route('api.search.suggestions', [], false) }}?q=' + encodeURIComponent(this.searchQuery));
            this.searchResults = await res.json();
        } catch (e) {
            this.searchResults = [];
        }
        this.searchLoading = false;
    }
}" x-init="$watch('searchOpen', val => { if(val) { $nextTick(() => { if($refs.searchInput) { $refs.searchInput.focus(); $refs.searchInput.select(); } }); } })" @keydown.window.ctrl.k.prevent="searchOpen = true" @keydown.window.escape="searchOpen = false">
    <!-- Main Header -->
    <header class="modern-header flex items-center justify-between shadow-md select-none relative z-30">
        <div class="flex items-center gap-2 sm:gap-4">
            <!-- Mobile Sidebar Hamburger Toggle Button -->
            <button @click="mobileMenuOpen = !mobileMenuOpen" 
                    type="button"
                    class="mobile-nav-toggle"
                    aria-label="Toggle navigation menu">
                <svg style="width: 22px; height: 22px;" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 6h16M4 12h16M4 18h16"></path>
                </svg>
            </button>

            <!-- Desktop Sidebar Collapse Toggle -->
            <button @click="sidebarCollapsed = !sidebarCollapsed"
                    type="button"
                    class="hidden md:inline-flex items-center justify-center p-1.5 rounded text-slate-800 hover:text-amber-900 hover:bg-amber-100/50 transition border border-amber-900/20"
                    :title="sidebarCollapsed ? 'Expand Navigation Sidebar' : 'Collapse Navigation Sidebar'">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path>
                </svg>
            </button>

            <a href="{{ route('home', [], false) }}" class="flex items-center gap-1.5 sm:gap-2.5 hover:opacity-90 transition">
                <img src="/styles/golddragon_sml.png" alt="RoL d20 Gold Dragon" class="h-8 sm:h-10 w-auto object-contain drop-shadow" />
                <span class="site-title text-xl sm:text-2xl font-bold tracking-tight">RoL d20</span>
            </a>
            <span class="hidden lg:inline text-xs text-amber-950 font-semibold border-l border-amber-800/30 pl-3 font-serif italic">Streamlined 3.5E High-Fantasy RPG</span>
        </div>

        <div class="flex items-center gap-1.5 sm:gap-3">
            <!-- Global Search Trigger -->
            <button type="button" @click="searchOpen = true" class="flex items-center gap-1.5 sm:gap-2 bg-amber-50/90 hover:bg-white text-slate-900 px-2 sm:px-3 py-1 sm:py-1.5 rounded-md border border-amber-800/30 text-xs shadow-sm font-semibold transition">
                <span>🔍 <span class="hidden sm:inline">Search rules...</span></span>
                <kbd class="hidden md:inline bg-amber-200/60 text-amber-950 px-1.5 py-0.5 rounded border border-amber-300 font-mono text-[10px]">Ctrl+K</kbd>
            </button>

            <!-- Quick Utilities Links -->
            <a href="{{ route('search', [], false) }}" class="text-xs text-amber-950 hover:text-amber-800 font-bold hidden md:inline">Compendium Search</a>
            <a href="{{ route('utilities.chargen', [], false) }}" class="btn-rol-primary text-xs py-1 px-2.5 sm:px-3">🧙‍♂️ PC Gen</a>

            <!-- User Auth Bar -->
            <div class="border-l border-amber-800/30 pl-1.5 sm:pl-3 flex items-center gap-1.5 sm:gap-2">
                @auth
                    <div class="flex items-center gap-1.5 sm:gap-2 text-xs">
                        <span class="inline-flex items-center gap-1 font-bold text-slate-900 bg-amber-100/80 px-2 py-0.5 rounded border border-amber-300 shadow-sm max-w-[100px] sm:max-w-none truncate">
                            @if(auth()->user()->isGM())
                                <span title="Game Master">👑 GM</span>
                            @else
                                <span title="Player">🧙‍♂️</span>
                            @endif
                            <span class="truncate">{{ auth()->user()->Name }}</span>
                        </span>
                        <a href="{{ route('logout', [], false) }}" class="text-xs text-red-800 hover:text-red-950 font-bold underline"
                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">Logout</a>
                        <form id="logout-form" action="{{ route('logout', [], false) }}" method="POST" class="hidden">
                            @csrf
                        </form>
                    </div>
                @else
                    <div class="flex items-center gap-1 sm:gap-1.5 text-xs">
                        <a href="{{ route('login', [], false) }}" class="btn-rol-secondary text-xs py-1 px-2 sm:px-2.5">Log In</a>
                        <a href="{{ route('register', [], false) }}" class="btn-rol-danger text-xs py-1 px-2 sm:px-2.5">Register</a>
                    </div>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Workspace Container -->
    <div class="flex-1 flex overflow-hidden relative">
        <!-- Mobile Sidebar Backdrop Overlay -->
        <div x-show="mobileMenuOpen" 
             @click="mobileMenuOpen = false" 
             class="sidebar-backdrop"
             :class="{ 'active': mobileMenuOpen }"
             style="display: none;"></div>

        <aside class="sidebar-drawer transition-all duration-200"
               :class="{ 'drawer-open': mobileMenuOpen, 'md:w-0 md:min-w-0 md:overflow-hidden md:border-none': sidebarCollapsed }">
            @include('layouts.partials.sidebar_toc')
        </aside>

        <!-- Main Content Area -->
        <main id="main-content" class="flex-1 overflow-y-auto p-3.5 sm:p-6 md:p-8 shadow-inner scroll-smooth w-full">
            <div class="{{ $containerClass ?? 'max-w-5xl mx-auto' }}">
                @if (session('status'))
                    <div role="status" class="mb-4 bg-emerald-50 border border-emerald-300 text-emerald-800 px-4 py-2.5 rounded text-xs font-semibold flex items-center justify-between shadow-sm">
                        <span>✨ {{ session('status') }}</span>
                        <button type="button" aria-label="Dismiss status message" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold text-sm">×</button>
                    </div>
                @endif
                @if (session('error'))
                    <div role="alert" class="mb-4 bg-red-50 border border-red-300 text-red-800 px-4 py-2.5 rounded text-xs font-semibold flex items-center justify-between shadow-sm">
                        <span>⚠️ {{ session('error') }}</span>
                        <button type="button" aria-label="Dismiss error message" onclick="this.parentElement.remove()" class="text-red-600 hover:text-red-900 font-bold text-sm">×</button>
                    </div>
                @endif
                @if (session('warning'))
                    <div role="status" class="mb-4 bg-amber-50 border border-amber-300 text-amber-900 px-4 py-2.5 rounded text-xs font-semibold flex items-center justify-between shadow-sm">
                        <span>⚠️ {{ session('warning') }}</span>
                        <button type="button" aria-label="Dismiss warning message" onclick="this.parentElement.remove()" class="text-amber-700 hover:text-amber-950 font-bold text-sm">×</button>
                    </div>
                @endif
                @if (isset($errors) && $errors->any())
                    <div class="mb-4 bg-red-50 border border-red-300 text-red-800 px-4 py-2.5 rounded text-xs font-semibold space-y-1 shadow-sm">
                        <div class="font-bold flex items-center gap-1.5">
                            <span>⚠️</span> Please fix the following errors:
                        </div>
                        <ul class="list-disc pl-5 text-[11px] space-y-0.5">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @yield('content')

                @if(empty($hideFooter))
                <!-- Site Legal & Licensing Footer -->
                <footer class="site-legal-footer no-print mt-16 pt-6 pb-4 border-t border-amber-900/20 text-center text-xs font-serif bg-transparent">
                    <p class="mb-1.5 text-slate-700 font-sans">
                        <strong>RoL d20 Role-Playing System</strong> &copy; {{ date('Y') }} &bull;
                        <a href="{{ route('rules.legal', [], false) }}" class="text-amber-900 hover:text-amber-950 underline font-semibold">Legal &amp; Open Game License (OGL)</a> &bull;
                        <a href="{{ route('rules.intro', [], false) }}" class="text-slate-700 hover:text-slate-950 underline">Introduction</a>
                    </p>
                    <p class="text-[11px] text-slate-600 max-w-2xl mx-auto font-sans leading-normal">
                        RoL d20 is published under the Open Game License (OGL v1.0a) and Creative Commons Attribution 4.0 International (CC-BY-4.0). Not affiliated with or endorsed by Wizards of the Coast LLC.
                    </p>
                </footer>
                @endif
            </div>
        </main>
    </div>

    <!-- Embedded RolCalc Footer -->
    @include('layouts.partials.rolcalc_footer')

    <!-- Ctrl+K Quick Search Modal -->
    <div x-show="searchOpen" role="dialog" aria-modal="true" aria-label="Quick Search" style="display: none; z-index: 9999;" class="fixed inset-0 z-[9999] overflow-y-auto bg-slate-900/75 backdrop-blur-sm p-4 md:p-12 flex justify-center items-start">
        <div @click.away="searchOpen = false" class="bg-slate-900 border border-slate-700 w-full max-w-2xl rounded-xl shadow-2xl overflow-hidden text-slate-200 relative z-[10000]">
            <!-- Search Header Input -->
            <div class="p-4 border-b border-slate-800 flex items-center gap-3">
                <span class="text-slate-400 text-lg" aria-hidden="true">🔍</span>
                <input type="search" aria-label="Search rules, skills, spells, items, and monsters" x-model="searchQuery" @input.debounce.250ms="performQuickSearch()" @keydown.enter="if (searchQuery.trim()) { window.location.href = '{{ route('search', [], false) }}?q=' + encodeURIComponent(searchQuery); }" x-ref="searchInput"
                       placeholder="Search all rules, skills, spells, items, monsters..."
                       class="bg-transparent text-white placeholder-slate-500 text-base focus:outline-none w-full">
                <button type="button" aria-label="Close search" @click="searchOpen = false" class="text-slate-400 hover:text-white text-sm font-semibold px-1.5 py-0.5 rounded">✕</button>
            </div>

            <!-- Search Results Dropdown -->
            <div class="max-h-96 overflow-y-auto p-2 divide-y divide-slate-800/50">
                <div x-show="searchLoading" class="p-4 text-center text-slate-400 text-sm">
                    Searching index...
                </div>

                <template x-if="searchResults.length > 0">
                    <div>
                        <template x-for="item in searchResults" :key="item.url">
                            <a :href="item.url" class="block p-3 hover:bg-slate-800 rounded-lg transition group">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-amber-400 group-hover:text-amber-300" x-text="item.title"></span>
                                    <span class="text-xs px-2 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700" x-text="item.category"></span>
                                </div>
                                <p class="text-xs text-slate-400 mt-1 line-clamp-2" style="color: #94a3b8 !important;" x-text="item.snippet"></p>
                            </a>
                        </template>
                    </div>
                </template>

                <div x-show="!searchLoading && searchQuery.length >= 2 && searchResults.length === 0" class="p-6 text-center text-slate-400 text-sm">
                    No matching rules, spells, or creatures found for "<span x-text="searchQuery"></span>".
                </div>

                <div x-show="searchQuery.length < 2" class="p-6 text-center text-slate-500 text-xs">
                    Type at least 2 characters to search across all chapters and reference tables.
                </div>
            </div>

            <!-- Footer actions -->
            <div class="p-3 bg-slate-950 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400">
                <span>Press <kbd class="bg-slate-800 px-1 py-0.5 rounded font-mono">ESC</kbd> to close</span>
                <a :href="'{{ route('search', [], false) }}?q=' + encodeURIComponent(searchQuery)" class="text-indigo-400 hover:underline">View all results &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Global Accessible Toast Notifications Region -->
    <div id="rol-toast-region" role="region" aria-label="Notifications" class="rol-toast-region"></div>
    <p class="sr-only">Screen reader notifications</p>
    <div id="rol-sr-announcer" aria-live="polite" aria-atomic="true" class="sr-only"></div>

    <!-- Global Native Confirmation & Prompt <dialog> (no role="dialog" or aria-modal; browser provides them natively) -->
    <dialog id="rol-confirm-dialog" aria-labelledby="rol-confirm-title" class="rol-dialog">
        <div class="bg-slate-900 text-amber-200 px-5 py-3.5 border-b-2 border-amber-700/60 flex items-center justify-between gap-3">
            <h2 id="rol-confirm-title" class="text-base font-bold font-serif tracking-wide !m-0 !p-0 !border-0 text-amber-200">Confirm Action</h2>
            <button type="button" id="rol-confirm-x" aria-label="Close dialog" class="text-slate-300 hover:text-white text-sm font-bold px-1.5 py-0.5 rounded">✕</button>
        </div>
        <form method="dialog" id="rol-confirm-form" class="p-5 space-y-4">
            <p id="rol-confirm-message" class="text-sm text-stone-800 leading-relaxed whitespace-pre-line"></p>
            <div id="rol-prompt-wrap" class="hidden">
                <label for="rol-prompt-input" class="sr-only">Value</label>
                <input type="text" id="rol-prompt-input" class="w-full px-3 py-2 bg-white border border-amber-900/30 rounded-lg text-sm text-stone-950 focus:outline-none focus:ring-2 focus:ring-amber-600">
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-amber-900/15">
                <button type="submit" value="cancel" id="rol-confirm-cancel" autofocus class="btn-rol-secondary text-xs py-2 px-4">Cancel</button>
                <button type="submit" value="confirm" id="rol-confirm-ok" class="btn-rol-primary text-xs py-2 px-4">Confirm</button>
            </div>
        </form>
    </dialog>

    <script>
        // Global Non-Blocking Toast Notifications (popover="manual" + ariaNotify / live-region fallback)
        (function () {
            const icons = { info: 'ℹ️', success: '✨', warning: '⚠️', error: '⚠️' };
            const activeToasts = [];
            const supportsPopover = 'popover' in HTMLElement.prototype;

            function repositionPopovers() {
                let offset = 68;
                activeToasts.forEach(item => {
                    if (item.el && item.el.isConnected) {
                        item.el.style.top = offset + 'px';
                        offset += item.el.offsetHeight + 8;
                    }
                });
            }

            function announce(text) {
                const msg = String(text ?? '');
                if (typeof document.ariaNotify === 'function') {
                    try { document.ariaNotify(msg); return; } catch (e) {}
                }
                const live = document.getElementById('rol-sr-announcer');
                if (live) {
                    live.textContent = '';
                    requestAnimationFrame(() => { live.textContent = msg; });
                }
            }

            window.rolToast = function (message, type = 'info', durationMs = 5500) {
                const region = document.getElementById('rol-toast-region');
                if (!region) return;
                const msg = String(message ?? '').trim();
                if (!msg) return;

                const priorFocus = document.activeElement;
                const toast = document.createElement('div');
                const safeType = ['info', 'success', 'warning', 'error'].includes(type) ? type : 'info';
                toast.className = 'rol-toast rol-toast-' + safeType;
                if (supportsPopover) {
                    toast.setAttribute('popover', 'manual');
                }

                const iconSpan = document.createElement('span');
                iconSpan.setAttribute('aria-hidden', 'true');
                iconSpan.textContent = icons[safeType] || 'ℹ️';

                const textSpan = document.createElement('span');
                textSpan.className = 'flex-1 break-words';
                textSpan.textContent = msg;

                const closeBtn = document.createElement('button');
                closeBtn.type = 'button';
                closeBtn.className = 'shrink-0 ml-1 px-1.5 py-0.5 rounded hover:bg-black/10 text-xs font-bold leading-none';
                closeBtn.setAttribute('aria-label', 'Dismiss notification');
                closeBtn.textContent = '✕';

                toast.appendChild(iconSpan);
                toast.appendChild(textSpan);
                toast.appendChild(closeBtn);
                region.appendChild(toast);

                const entry = { el: toast, timer: null, paused: false, priorFocus };
                activeToasts.push(entry);

                const dismiss = (userInitiated = false) => {
                    if (entry.timer) clearTimeout(entry.timer);
                    const wasFocused = toast.contains(document.activeElement);
                    const idx = activeToasts.indexOf(entry);
                    if (idx !== -1) activeToasts.splice(idx, 1);
                    try {
                        if (supportsPopover && toast.matches(':popover-open')) toast.hidePopover();
                    } catch (e) {}
                    toast.remove();
                    if (supportsPopover) repositionPopovers();
                    if (userInitiated && wasFocused) {
                        const next = activeToasts[0];
                        if (next && next.el) {
                            const btn = next.el.querySelector('button');
                            if (btn) btn.focus();
                        } else if (priorFocus && typeof priorFocus.focus === 'function' && document.contains(priorFocus)) {
                            priorFocus.focus();
                        }
                    }
                };

                closeBtn.addEventListener('click', () => dismiss(true));

                const startTimer = () => {
                    if (durationMs <= 0) return;
                    if (entry.timer) clearTimeout(entry.timer);
                    entry.timer = setTimeout(() => {
                        if (!entry.paused && !toast.contains(document.activeElement)) {
                            dismiss(false);
                        }
                    }, durationMs);
                };

                toast.addEventListener('focusin', () => { entry.paused = true; if (entry.timer) clearTimeout(entry.timer); });
                toast.addEventListener('focusout', () => { entry.paused = false; startTimer(); });
                toast.addEventListener('mouseenter', () => { entry.paused = true; if (entry.timer) clearTimeout(entry.timer); });
                toast.addEventListener('mouseleave', () => { entry.paused = false; startTimer(); });

                if (supportsPopover) {
                    try { toast.showPopover(); } catch (e) {}
                    repositionPopovers();
                }
                announce(msg);
                startTimer();
            };

            // Global Native Modal Confirmation & Prompt Helpers
            let dialogQueue = Promise.resolve();

            function openRolDialog({ title = 'Confirm Action', message = '', confirmText = 'Confirm', cancelText = 'Cancel', danger = false, promptMode = false, defaultValue = '' } = {}) {
                const run = () => new Promise((resolve) => {
                    const dlg = document.getElementById('rol-confirm-dialog');
                    if (!dlg || typeof dlg.showModal !== 'function') {
                        if (promptMode) return resolve(window.prompt(message, defaultValue));
                        return resolve(window.confirm(message));
                    }
                    const titleEl = document.getElementById('rol-confirm-title');
                    const msgEl = document.getElementById('rol-confirm-message');
                    const promptWrap = document.getElementById('rol-prompt-wrap');
                    const promptInput = document.getElementById('rol-prompt-input');
                    const okBtn = document.getElementById('rol-confirm-ok');
                    const cancelBtn = document.getElementById('rol-confirm-cancel');
                    const xBtn = document.getElementById('rol-confirm-x');

                    titleEl.textContent = title;
                    msgEl.textContent = message;
                    okBtn.textContent = confirmText;
                    cancelBtn.textContent = cancelText;
                    okBtn.className = danger ? 'btn-rol-danger text-xs py-2 px-4' : 'btn-rol-primary text-xs py-2 px-4';

                    if (promptMode) {
                        promptWrap.classList.remove('hidden');
                        promptInput.value = String(defaultValue ?? '');
                    } else {
                        promptWrap.classList.add('hidden');
                        promptInput.value = '';
                    }

                    const onXClick = () => dlg.close('cancel');
                    const onClose = () => {
                        const ret = dlg.returnValue;
                        dlg.returnValue = '';
                        xBtn.removeEventListener('click', onXClick);
                        if (promptMode) {
                            resolve(ret === 'confirm' ? promptInput.value : null);
                        } else {
                            resolve(ret === 'confirm');
                        }
                    };

                    xBtn.addEventListener('click', onXClick);
                    dlg.addEventListener('close', onClose, { once: true });
                    dlg.showModal();
                    if (promptMode) {
                        promptInput.focus();
                        promptInput.select();
                    } else if (danger) {
                        cancelBtn.focus();
                    } else {
                        okBtn.focus();
                    }
                });

                dialogQueue = dialogQueue.then(run, run);
                return dialogQueue;
            }

            window.rolConfirm = function (message, opts = {}) {
                return openRolDialog({
                    title: opts.title || 'Confirm Action',
                    message: String(message ?? ''),
                    confirmText: opts.confirmText || 'Confirm',
                    cancelText: opts.cancelText || 'Cancel',
                    danger: opts.danger !== undefined ? !!opts.danger : true,
                    promptMode: false
                });
            };

            window.rolPrompt = function (message, defaultValue = '', opts = {}) {
                return openRolDialog({
                    title: opts.title || 'Enter Value',
                    message: String(message ?? ''),
                    confirmText: opts.confirmText || 'OK',
                    cancelText: opts.cancelText || 'Cancel',
                    danger: false,
                    promptMode: true,
                    defaultValue
                });
            };

            window.rolConfirmForm = function (formEl, message, opts = {}) {
                if (!formEl) return false;
                window.rolConfirm(message, opts).then(ok => {
                    if (ok) formEl.submit();
                });
                return false;
            };
        })();

        // Safe clipboard helper with fallback for non-HTTPS (HTTP LAN / NAS) deployments
        window.rolCopyText = function (text) {
            const str = String(text ?? '');
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(str).catch(() => window.rolCopyTextFallback(str));
            }
            return Promise.resolve(window.rolCopyTextFallback(str));
        };
        window.rolCopyTextFallback = function (str) {
            try {
                const ta = document.createElement('textarea');
                ta.value = str;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                return true;
            } catch (e) {
                return false;
            }
        };

        document.addEventListener('DOMContentLoaded', () => {
            // Smooth scroll for in-page anchors inside main container
            document.querySelectorAll('nav a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    const targetId = this.getAttribute('href').substring(1);
                    if (!targetId) return;
                    const targetElem = document.getElementById(targetId) || document.querySelector('[name="' + targetId + '"]');
                    if (targetElem) {
                        e.preventDefault();
                        targetElem.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        if (history.pushState) {
                            history.pushState(null, null, '#' + targetId);
                        }
                    }
                });
            });

            // If page loaded with a hash, scroll to it
            if (window.location.hash) {
                const initialTarget = document.getElementById(window.location.hash.substring(1));
                if (initialTarget) {
                    setTimeout(() => initialTarget.scrollIntoView({ behavior: 'smooth', block: 'start' }), 100);
                }
            }
        });
    </script>
</body>
</html>
