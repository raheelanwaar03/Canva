@extends('layouts.app')

@php
    $headerTitle = 'Daily Tasks';
@endphp

@section('content')
    <div class="space-y-3 pt-1 pb-6">

        @if ($isFirstTaskBonus ?? false)
            <div class="p-4 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-2xl shadow-md space-y-1">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-gift text-amber-300 text-sm"></i>
                    <h4 class="text-xs font-black uppercase tracking-wide">New User Welcome Bonus Active</h4>
                </div>
                <p class="text-[11px] text-white/90 leading-relaxed">
                    Complete your first task to receive <strong>Rs. 50 Joining Bonus + Rs. 5 Task Earning (Rs.
                        55 total)</strong> directly in your Main Wallet!
                </p>
            </div>
        @endif

        @if (session('success'))
            <div
                class="p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl text-xs font-semibold shadow-sm">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs font-semibold shadow-sm">
                {{ session('error') }}
            </div>
        @endif

        <!-- Dynamic AJAX Alert -->
        <div id="taskAlert" class="hidden p-3 rounded-2xl text-xs font-semibold shadow-sm"></div>

        <!-- Task Lock / Countdown Status Banner -->
        {{-- @if (!$eligibility['unlocked'])
            <div class="bg-gradient-to-r from-rose-500 to-pink-600 rounded-2xl p-4 text-white shadow-lg space-y-2">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-lock text-base"></i>
                    <h3 class="font-extrabold text-sm">Tasks Locked — Referral Required</h3>
                </div>
                <p class="text-[11px] text-white/95 leading-relaxed">{{ $eligibility['reason'] }}</p>
                @if (!$activeSub)
                    <a href="{{ route('packages.index') }}"
                        class="inline-block mt-1 px-3.5 py-1.5 bg-white text-rose-600 rounded-xl text-xs font-bold shadow-sm">
                        Choose Plan →
                    </a>
                @else
                    <a href="{{ route('team') }}"
                        class="inline-flex items-center space-x-1.5 mt-1 px-3.5 py-1.5 bg-white text-rose-600 rounded-xl text-xs font-extrabold shadow-sm">
                        <i class="fa-solid fa-users text-[11px]"></i>
                        <span>Invite 1 Direct Member →</span>
                    </a>
                @endif
            </div>
        @else
            <div
                class="bg-indigo-50/90 border border-indigo-100 rounded-2xl px-4 py-2.5 flex items-center justify-between gap-2">
                <div class="flex items-center space-x-2">
                    <i class="fa-solid fa-unlock text-indigo-600 text-xs"></i>
                    <span class="text-[11px] font-bold text-indigo-900">{{ $eligibility['reason'] }}</span>
                </div>
                <span class="px-2.5 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-black whitespace-nowrap">
                    {{ $eligibility['days_left'] }}d Left
                </span>
            </div>
        @endif --}}

        <!-- TASKS LIST -->
        <div class="space-y-3">
            @php
                $illustrations = [
                    '<svg viewBox="0 0 120 80" class="w-full h-full object-cover rounded-2xl">
                    <defs><linearGradient id="gLap" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#38bdf8"/><stop offset="100%" stop-color="#6366f1"/></linearGradient></defs>
                    <rect width="120" height="80" rx="16" fill="#f0fdf4"/>
                    <rect x="25" y="15" width="70" height="44" rx="6" fill="#1e293b"/>
                    <rect x="29" y="19" width="62" height="36" rx="3" fill="url(#gLap)"/>
                    <text x="60" y="42" fill="#ffffff" font-family="Dancing Script, cursive" font-size="16" font-weight="bold" text-anchor="middle">Canva</text>
                    <rect x="18" y="58" width="84" height="5" rx="2.5" fill="#94a3b8"/>
                </svg>',
                    '<svg viewBox="0 0 120 80" class="w-full h-full object-cover rounded-2xl">
                    <defs><linearGradient id="gPho" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#60a5fa"/><stop offset="100%" stop-color="#3b82f6"/></linearGradient></defs>
                    <rect width="120" height="80" rx="16" fill="#eff6ff"/>
                    <rect x="36" y="14" width="50" height="50" rx="10" fill="#bfdbfe" transform="rotate(10 61 39)"/>
                    <rect x="30" y="15" width="50" height="50" rx="10" fill="url(#gPho)"/>
                    <circle cx="44" cy="27" r="4" fill="#ffffff"/>
                    <polygon points="34,56 46,38 56,50 64,42 76,56" fill="#ffffff"/>
                </svg>',
                    '<svg viewBox="0 0 120 80" class="w-full h-full object-cover rounded-2xl">
                    <defs><linearGradient id="gLogo" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#00c6ff"/><stop offset="100%" stop-color="#9333ea"/></linearGradient></defs>
                    <rect width="120" height="80" rx="16" fill="#f5f3ff"/>
                    <rect x="35" y="15" width="50" height="50" rx="14" fill="url(#gLogo)"/>
                    <text x="60" y="50" fill="#ffffff" font-family="Dancing Script, cursive" font-size="32" font-weight="bold" text-anchor="middle">C</text>
                </svg>',
                    '<svg viewBox="0 0 120 80" class="w-full h-full object-cover rounded-2xl">
                    <defs><linearGradient id="gTxt" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#38bdf8"/><stop offset="100%" stop-color="#0284c7"/></linearGradient></defs>
                    <rect width="120" height="80" rx="16" fill="#f0f9ff"/>
                    <rect x="30" y="15" width="54" height="50" rx="10" fill="#ffffff" stroke="#bae6fd" stroke-width="2"/>
                    <rect x="28" y="13" width="6" height="6" fill="#0284c7" rx="1"/>
                    <rect x="80" y="13" width="6" height="6" fill="#0284c7" rx="1"/>
                    <rect x="28" y="61" width="6" height="6" fill="#0284c7" rx="1"/>
                    <rect x="80" y="61" width="6" height="6" fill="#0284c7" rx="1"/>
                    <text x="57" y="49" fill="url(#gTxt)" font-family="Arial, sans-serif" font-size="28" font-weight="900" text-anchor="middle">T</text>
                    <polygon points="72,46 84,58 78,60 76,68 70,54" fill="#6366f1"/>
                </svg>',
                    '<svg viewBox="0 0 120 80" class="w-full h-full object-cover rounded-2xl">
                    <rect width="120" height="80" rx="16" fill="#faf5ff"/>
                    <rect x="30" y="18" width="16" height="44" rx="4" fill="#0284c7"/>
                    <rect x="48" y="18" width="16" height="44" rx="4" fill="#6366f1"/>
                    <rect x="66" y="18" width="16" height="44" rx="4" fill="#ec4899"/>
                    <circle cx="38" cy="26" r="3" fill="#ffffff"/>
                    <circle cx="56" cy="26" r="3" fill="#ffffff"/>
                    <circle cx="74" cy="26" r="3" fill="#ffffff"/>
                </svg>',
                    '<svg viewBox="0 0 120 80" class="w-full h-full object-cover rounded-2xl">
                    <defs><linearGradient id="gElem" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#00c6ff"/><stop offset="100%" stop-color="#4f46e5"/></linearGradient></defs>
                    <rect width="120" height="80" rx="16" fill="#f0fdfa"/>
                    <rect x="30" y="22" width="28" height="28" rx="6" fill="url(#gElem)"/>
                    <circle cx="74" cy="30" r="12" fill="#c084fc"/>
                    <polygon points="74,44 63,60 85,60" fill="#38bdf8"/>
                </svg>',
                    '<svg viewBox="0 0 120 80" class="w-full h-full object-cover rounded-2xl">
                    <defs><linearGradient id="gVid" x1="0%" y1="0%" x2="100%" y2="100%"><stop offset="0%" stop-color="#00c6ff"/><stop offset="100%" stop-color="#7c3aed"/></linearGradient></defs>
                    <rect width="120" height="80" rx="16" fill="#eef2ff"/>
                    <rect x="25" y="18" width="70" height="44" rx="10" fill="url(#gVid)"/>
                    <polygon points="56,33 69,40 56,47" fill="#ffffff"/>
                    <line x1="33" y1="52" x2="87" y2="52" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" opacity="0.6"/>
                    <line x1="33" y1="52" x2="52" y2="52" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round"/>
                </svg>',
                ];

                $defaultTitles = [
                    'Canva Picture',
                    'Canva Photo',
                    'Canva Logo',
                    'Canva Text',
                    'Canva Design',
                    'Canva Elements',
                    'Canva Video',
                ];
            @endphp

            @forelse($tasks as $index => $t)
                @php
                    $isDone = in_array($t->id, $completedTaskIds);
                    $canWatch = $eligibility['unlocked'] && !$isDone && $completedTodayCount < $dailyLimit;
                    $svgIllustration = $illustrations[$index % count($illustrations)];
                    $displayTitle = $t->title ?: $defaultTitles[$index % count($defaultTitles)] ?? 'Partner Task';
                    $taskUrl = $t->url ?? ($t->link ?? ($t->ad_url ?? '#'));
                @endphp

                <div id="task-card-{{ $t->id }}"
                    class="bg-white rounded-3xl p-3 flex items-center justify-between shadow-sm border border-slate-100 hover:shadow-md transition {{ $isDone ? 'opacity-50 bg-slate-50' : '' }}">

                    <!-- Left: 3D Illustration Mockup -->
                    <div
                        class="w-24 h-16 rounded-2xl overflow-hidden flex-shrink-0 shadow-sm border border-slate-100 flex items-center justify-center bg-slate-50">
                        {!! $svgIllustration !!}
                    </div>

                    <!-- Center: Task Title & Clean Status -->
                    <div class="flex-1 px-3.5">
                        <h3 class="text-xs sm:text-sm font-extrabold text-slate-900 leading-snug">{{ $displayTitle }}</h3>
                        <span id="task-status-{{ $t->id }}"
                            class="text-[10px] {{ $isDone ? 'text-emerald-600' : 'text-slate-400' }} font-semibold block mt-0.5">
                            @if ($isDone)
                                Completed
                            @else
                                Verified Partner Ad
                            @endif
                        </span>
                    </div>

                    <!-- Right: Auto-Complete Play Button -->
                    <div class="flex items-center" id="task-action-{{ $t->id }}">
                        @if ($isDone)
                            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-sm shadow-inner"
                                title="Completed">
                                <i class="fa-solid fa-check text-emerald-500 text-base"></i>
                            </div>
                        @elseif($canWatch)
                            <a href="{{ $taskUrl }}" target="_blank" rel="noopener noreferrer"
                                id="play-btn-{{ $t->id }}"
                                onclick="completeTaskOnOpen({{ $t->id }}, '{{ route('tasks.start', $t->id) }}')"
                                style="background: linear-gradient(135deg, #00c6ff 0%, #0072ff 50%, #7c3aed 100%);"
                                class="w-12 h-12 rounded-full text-white flex items-center justify-center shadow-md hover:scale-105 active:scale-95 transition-transform"
                                title="Open Task">
                                <i class="fa-solid fa-play text-sm ml-0.5"></i>
                            </a>
                        @else
                            <button disabled
                                class="w-12 h-12 rounded-full bg-slate-100 text-slate-300 flex items-center justify-center text-sm cursor-not-allowed">
                                <i class="fa-solid fa-lock text-xs"></i>
                            </button>
                        @endif
                    </div>

                </div>
            @empty
                <div class="bg-white rounded-3xl p-8 text-center text-xs text-slate-400 shadow-sm">
                    No tasks available right now.
                </div>
            @endforelse
        </div>

        <!-- ======================================================= -->
        <!-- CANVA CREATIVE HUB SHOWCASE (Shown when scrolling down) -->
        <!-- ======================================================= -->
        <div class="space-y-3.5 pt-3">

           <!-- ======================================================= -->
        <!-- CANVA CREATIVE HUB SHOWCASE (Shown when scrolling down) -->
        <!-- ======================================================= -->
        <div class="space-y-3.5 pt-3">

            <!-- 1. Eye-Catching Hero Brochure: Canva Creative Hub -->
            <div class="relative rounded-3xl overflow-hidden shadow-xl border border-white/40"
                style="background: linear-gradient(135deg, #00c4cc 0%, #3b82f6 42%, #7c3aed 80%, #ec4899 100%);">

                <!-- Ambient glowing background orbs -->
                <div class="absolute -top-10 -left-10 w-36 h-36 rounded-full bg-white/20 blur-2xl pointer-events-none"></div>
                <div class="absolute -bottom-12 right-2 w-40 h-40 rounded-full bg-cyan-300/30 blur-2xl pointer-events-none"></div>
                <div class="absolute top-2 right-1/3 w-20 h-20 rounded-full bg-fuchsia-400/25 blur-xl pointer-events-none"></div>

                <!-- Subtle grid shine overlay -->
                <div class="absolute inset-0 opacity-[0.08] pointer-events-none"
                    style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 16px 16px;"></div>

                <div class="relative z-10 flex items-center justify-between px-4 py-5 min-h-[146px] gap-2">

                    <!-- Left: Floating Desk & Laptop Card -->
                    <div class="w-[50%] flex-shrink-0">
                        <div class="bg-white/15 backdrop-blur-md rounded-2xl p-1.5 border border-white/30 shadow-lg">
                            <svg viewBox="0 0 210 120" class="w-full h-auto rounded-xl">
                                <defs>
                                    <linearGradient id="hubScreen" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#06b6d4" />
                                        <stop offset="55%" stop-color="#3b82f6" />
                                        <stop offset="100%" stop-color="#9333ea" />
                                    </linearGradient>
                                    <linearGradient id="hubBg" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#f0f9ff" />
                                        <stop offset="100%" stop-color="#ede9fe" />
                                    </linearGradient>
                                    <linearGradient id="hubMug" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#38bdf8" />
                                        <stop offset="100%" stop-color="#8b5cf6" />
                                    </linearGradient>
                                </defs>

                                <rect width="210" height="120" rx="12" fill="url(#hubBg)" />

                                <!-- Desk Surface -->
                                <rect x="0" y="96" width="210" height="24" fill="#c7d2fe" opacity="0.6" />
                                <rect x="0" y="96" width="210" height="3" fill="#a5b4fc" opacity="0.7" />

                                <!-- Plant Pot -->
                                <path d="M16 74 H34 L31 96 H19 Z" fill="#f97316" />
                                <path d="M14 71 H36 V75 H14 Z" fill="#ea580c" rx="2" />
                                <ellipse cx="20" cy="60" rx="4" ry="11" fill="#10b981" transform="rotate(-20 20 60)" />
                                <ellipse cx="25" cy="57" rx="4" ry="13" fill="#059669" />
                                <ellipse cx="30" cy="61" rx="4" ry="10" fill="#34d399" transform="rotate(20 30 61)" />

                                <!-- Lamp -->
                                <line x1="142" y1="0" x2="142" y2="30" stroke="#f59e0b" stroke-width="2" />
                                <path d="M132 34 Q142 22 152 34 Z" fill="#fb7185" />
                                <circle cx="142" cy="36" r="4" fill="#fef08a" />

                                <!-- Laptop -->
                                <rect x="52" y="28" width="88" height="60" rx="6" fill="#0f172a" />
                                <rect x="57" y="33" width="78" height="50" rx="3" fill="url(#hubScreen)" />
                                <text x="96" y="64" fill="#ffffff" font-family="Dancing Script, Georgia, serif" font-size="22" font-weight="700" text-anchor="middle">Canva</text>
                                <path d="M40 88 H152 L147 96 H45 Z" fill="#334155" />
                                <rect x="86" y="88" width="20" height="3" rx="1.5" fill="#94a3b8" />

                                <!-- Pencil Holder -->
                                <rect x="148" y="76" width="16" height="20" rx="3" fill="#e0f2fe" stroke="#7dd3fc" stroke-width="1" />
                                <line x1="152" y1="76" x2="149" y2="62" stroke="#f59e0b" stroke-width="2.5" stroke-linecap="round" />
                                <line x1="156" y1="76" x2="156" y2="59" stroke="#ec4899" stroke-width="2.5" stroke-linecap="round" />
                                <line x1="160" y1="76" x2="164" y2="64" stroke="#0ea5e9" stroke-width="2.5" stroke-linecap="round" />

                                <!-- Mug -->
                                <rect x="169" y="78" width="18" height="18" rx="4" fill="#ffffff" stroke="#cbd5e1" stroke-width="1" />
                                <path d="M187 82 H191 A3 3 0 0 1 191 91 H187" fill="none" stroke="#cbd5e1" stroke-width="2" />
                                <circle cx="178" cy="87" r="6" fill="url(#hubMug)" />
                                <text x="178" y="90.5" fill="#ffffff" font-family="Georgia, serif" font-size="9" font-weight="700" text-anchor="middle">C</text>
                            </svg>
                        </div>
                    </div>

                    <!-- Right: Bold Brochure Text & Badge -->
                    <div class="w-[50%] text-left pl-2 space-y-1.5">
                        <span class="inline-flex items-center space-x-1 px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-sm border border-white/30 text-[9px] font-black uppercase tracking-widest text-white shadow-sm">
                            <i class="fa-solid fa-sparkles text-amber-300 text-[9px]"></i>
                            <span>Featured Studio</span>
                        </span>

                        <div class="text-3xl font-black text-white tracking-tight leading-none drop-shadow-sm"
                            style="font-family: 'Dancing Script', Georgia, serif;">
                            Canva
                        </div>

                        <div class="text-sm font-black text-white leading-tight drop-shadow-sm">
                            Creative Hub
                        </div>

                        <p class="text-[10px] font-medium text-white/90 leading-snug">
                            Templates, trends & pro visuals in one place.
                        </p>

                        <!-- Accent underline -->
                        <div class="w-16 h-1 rounded-full bg-gradient-to-r from-amber-300 via-pink-300 to-cyan-200 mt-1"></div>
                    </div>

                </div>
            </div>

            <!-- 2. 4 Category Feature Tiles -->
            <div class="grid grid-cols-4 gap-2">
                <!-- Design Templates -->
                <div class="bg-white/95 rounded-2xl p-2.5 text-center shadow-sm border border-slate-100 flex flex-col items-center justify-center space-y-1.5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-rose-50 via-purple-50 to-sky-50 flex items-center justify-center">
                        <svg viewBox="0 0 36 36" class="w-7 h-7">
                            <circle cx="17" cy="19" r="11" fill="#fde68a" />
                            <circle cx="12" cy="16" r="2.2" fill="#ec4899" />
                            <circle cx="17" cy="12" r="2.2" fill="#8b5cf6" />
                            <circle cx="22" cy="16" r="2.2" fill="#0ea5e9" />
                            <path d="M21 20 L30 9" stroke="#f43f5e" stroke-width="3" stroke-linecap="round" />
                        </svg>
                    </div>
                    <span class="text-[10px] font-bold text-slate-800 leading-tight">Design<br>Templates</span>
                </div>

                <!-- Creative Projects -->
                <div class="bg-white/95 rounded-2xl p-2.5 text-center shadow-sm border border-slate-100 flex flex-col items-center justify-center space-y-1.5">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center">
                        <svg viewBox="0 0 36 36" class="w-7 h-7">
                            <polygon points="18,6 30,13 18,20 6,13" fill="#60a5fa" />
                            <polygon points="18,13 30,20 18,27 6,20" fill="#6366f1" opacity="0.85" />
                            <polygon points="18,20 30,27 18,32 6,27" fill="#7c3aed" opacity="0.7" />
                        </svg>
                    </div>
                    <span class="text-[10px] font-bold text-slate-800 leading-tight">Creative<br>Projects</span>
                </div>

                <!-- Visual Designs -->
                <div class="bg-white/95 rounded-2xl p-2.5 text-center shadow-sm border border-slate-100 flex flex-col items-center justify-center space-y-1.5">
                    <div class="w-10 h-10 rounded-xl bg-violet-50 flex items-center justify-center">
                        <svg viewBox="0 0 36 36" class="w-7 h-7">
                            <rect x="5" y="7" width="26" height="22" rx="5" fill="#7c3aed" />
                            <circle cx="13" cy="14" r="2.5" fill="#ffffff" />
                            <polygon points="9,25 16,17 21,22 24,19 28,25" fill="#ffffff" />
                        </svg>
                    </div>
                    <span class="text-[10px] font-bold text-slate-800 leading-tight">Visual<br>Designs</span>
                </div>

                <!-- Creative Tools -->
                <div class="bg-white/95 rounded-2xl p-2.5 text-center shadow-sm border border-slate-100 flex flex-col items-center justify-center space-y-1.5">
                    <div class="w-10 h-10 rounded-xl bg-sky-50 flex items-center justify-center">
                        <svg viewBox="0 0 36 36" class="w-7 h-7">
                            <rect x="6" y="6" width="10" height="10" rx="3" fill="#8b5cf6" />
                            <rect x="20" y="6" width="10" height="10" rx="3" fill="#6366f1" />
                            <rect x="6" y="20" width="10" height="10" rx="3" fill="#3b82f6" />
                            <rect x="20" y="20" width="10" height="10" rx="3" fill="#a855f7" />
                        </svg>
                    </div>
                    <span class="text-[10px] font-bold text-slate-800 leading-tight">Creative<br>Tools</span>
                </div>
            </div>

            <!-- 3. Explore Canva Resources Pill Bar -->
            <a href="#" rel="noopener noreferrer"
                class="flex items-center justify-between bg-white rounded-full p-1.5 pr-4 shadow-md border border-slate-100 hover:shadow-lg transition">
                <div class="flex items-center space-x-3">
                    <span
                        style="background: linear-gradient(135deg, #00c4cc 0%, #3b82f6 55%, #7c3aed 100%); font-family: 'Dancing Script', Georgia, serif;"
                        class="px-5 py-2 rounded-full text-white text-base font-black leading-none shadow-sm">
                        Canva
                    </span>
                    <span class="h-6 w-px bg-slate-200"></span>
                    <span class="text-xs font-extrabold text-slate-900 tracking-tight">
                        Explore Canva Resources
                    </span>
                </div>
                <i class="fa-solid fa-chevron-right text-indigo-600 text-xs"></i>
            </a>

            <!-- 4. 3 Visual Preview Cards Row (1.jpg | 3.jpg | 2.png) -->
            <div class="grid grid-cols-3 gap-2.5 pt-1 items-center">
                <!-- Left: 1.jpg -->
                <div class="bg-white rounded-2xl p-1 shadow-sm border border-indigo-100 overflow-hidden aspect-[4/3] group">
                    <img src="{{ asset('images/1.jpg') }}" alt="Canva Design Collage"
                        class="w-full h-full object-cover rounded-xl group-hover:scale-105 transition duration-300"
                        loading="lazy">
                </div>

                <!-- Middle (Featured): 3.jpg -->
                <div class="bg-white rounded-2xl p-1 shadow-md ring-2 ring-indigo-300/70 overflow-hidden aspect-[4/3] scale-[1.04] z-10 group">
                    <img src="{{ asset('images/3.jpg') }}" alt="Canva Design Trends"
                        class="w-full h-full object-cover rounded-xl group-hover:scale-105 transition duration-300"
                        loading="lazy">
                </div>

                <!-- Right: 2.png -->
                <div class="bg-white rounded-2xl p-1 shadow-sm border border-indigo-100 overflow-hidden aspect-[4/3] group">
                    <img src="{{ asset('images/2.png') }}" alt="Canva Creative Suite"
                        class="w-full h-full object-cover rounded-xl group-hover:scale-105 transition duration-300"
                        loading="lazy">
                </div>
            </div>

        </div>

        </div>

        <script>
            const inProgressTasks = {};

            function showTaskAlert(message, type = 'success') {
                const alertBox = document.getElementById('taskAlert');
                if (!alertBox) return;

                alertBox.textContent = message;
                if (type === 'success') {
                    alertBox.className =
                        'p-3 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl text-xs font-semibold shadow-sm';
                } else {
                    alertBox.className =
                        'p-3 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-xs font-semibold shadow-sm';
                }
            }

            function completeTaskOnOpen(taskId, startUrl) {
                if (inProgressTasks[taskId]) return;
                inProgressTasks[taskId] = true;

                const card = document.getElementById(`task-card-${taskId}`);
                const actionArea = document.getElementById(`task-action-${taskId}`);
                const statusText = document.getElementById(`task-status-${taskId}`);

                // لنک نئے ٹیب میں فوراً کھلے گا، اور ساتھ ہی بیک اینڈ پر ارننگ ایڈ ہو جائے گی
                fetch(startUrl, {
                        method: 'POST',
                        keepalive: true,
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(async (res) => {
                        const data = await res.json().catch(() => ({}));

                        if (res.ok && data.status === 'completed') {
                            if (card) {
                                card.classList.add('opacity-50', 'bg-slate-50');
                            }
                            if (statusText) {
                                statusText.textContent = 'Completed';
                                statusText.classList.remove('text-slate-400');
                                statusText.classList.add('text-emerald-600');
                            }
                            if (actionArea) {
                                actionArea.innerHTML = `
                            <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center text-sm shadow-inner" title="Completed">
                                <i class="fa-solid fa-check text-emerald-500 text-base"></i>
                            </div>
                        `;
                            }
                            showTaskAlert(data.message || 'Task completed! Earning added.', 'success');

                            if (data.completed_today >= data.daily_limit) {
                                setTimeout(() => window.location.reload(), 800);
                            }
                        } else {
                            delete inProgressTasks[taskId];
                            showTaskAlert(data.message || 'Could not complete task.', 'error');
                        }
                    })
                    .catch(() => {
                        delete inProgressTasks[taskId];
                        showTaskAlert('Network error. Please try again.', 'error');
                    });
            }
        </script>
    @endsection
