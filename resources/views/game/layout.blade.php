<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Monkey Island') - {{ config('app.name', 'Monkey Island') }}</title>

    <!-- Thai-first Fonts: IBM Plex Sans Thai & Prompt -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&family=Prompt:wght@500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')
</head>
<body class="font-sans antialiased bg-[#F8FAFC] text-slate-900">
    @php
        $isGameRoute = request()->routeIs('home', 'game.index', 'game.play', 'game.question', 'game.results', 'game.ranking-start');
        $isLeaderboardRoute = request()->routeIs('game.leaderboard');
        $isGachaRoute = request()->routeIs('gacha.*');
        $isCardsRoute = request()->routeIs('cards.*');
        $nickname = request()->cookie('player_nickname');
    @endphp

    <div class="game-container flex flex-col min-h-screen">
        <!-- Top Pill Navigation Bar -->
        <nav class="game-nav sticky top-0 z-50">
            <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
                <!-- Logo -->
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-slate-900 no-underline shrink-0">
                    <span class="w-9 h-9 rounded-xl bg-blue-600/10 border border-blue-600/15 flex items-center justify-center text-xl">🐵</span>
                    <span class="text-base sm:text-lg font-extrabold heading-font tracking-tight text-slate-900">Monkey Island</span>
                </a>

                <!-- Center Pill Tabs (Desktop / Tablet) -->
                <div class="hidden sm:flex items-center gap-1 bg-slate-100/90 p-1 rounded-full border border-slate-200/80">
                    <a href="{{ route('game.index') }}"
                       class="px-4 py-1.5 rounded-full text-sm font-semibold transition flex items-center gap-1.5 {{ $isGameRoute ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>เล่นเกม</span>
                    </a>
                    <a href="{{ route('game.leaderboard') }}"
                       class="px-4 py-1.5 rounded-full text-sm font-semibold transition flex items-center gap-1.5 {{ $isLeaderboardRoute ? 'bg-white text-violet-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9V5a1 1 0 011-1h8a1 1 0 011 1v7a5 5 0 01-10 0zM5 7h2m10 0h2"/></svg>
                        <span>อันดับ</span>
                    </a>
                    <a href="{{ route('gacha.index') }}"
                       class="px-4 py-1.5 rounded-full text-sm font-semibold transition flex items-center gap-1.5 {{ $isGachaRoute ? 'bg-white text-orange-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
                        <span>กาชา</span>
                    </a>
                    <a href="{{ route('cards.collection') }}"
                       class="px-4 py-1.5 rounded-full text-sm font-semibold transition flex items-center gap-1.5 {{ $isCardsRoute ? 'bg-white text-emerald-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                        <span>การ์ด</span>
                    </a>
                </div>

                <!-- Right: Player Profile Chip -->
                <div class="flex items-center gap-2 shrink-0">
                    @if($nickname)
                        <a href="{{ route('player.edit-nickname') }}"
                           class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 hover:bg-slate-200/80 border border-slate-200 text-slate-800 text-xs sm:text-sm font-semibold transition max-w-[150px] sm:max-w-[200px]">
                            <span class="w-6 h-6 rounded-full bg-blue-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($nickname, 0, 1)) }}
                            </span>
                            <span class="truncate">{{ $nickname }}</span>
                        </a>
                    @else
                        <a href="{{ route('player.nickname-setup') }}"
                           class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold transition">
                            <span>ตั้งชื่อเล่น</span>
                        </a>
                    @endif
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <main class="flex-1 pb-24 sm:pb-10">
            @yield('content')
        </main>

        <!-- Footer (Desktop) -->
        <footer class="hidden sm:block text-center py-6 text-slate-400 text-xs border-t border-slate-200/60 bg-white/60">
            <p>🐵 Monkey Island Quiz &copy; {{ date('Y') }}</p>
        </footer>

        <!-- Mobile Bottom Navigation Bar -->
        <nav class="sm:hidden fixed bottom-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-4px_16px_rgba(15,23,42,0.06)]">
            <div class="grid grid-cols-4 h-16 max-w-md mx-auto">
                <a href="{{ route('game.index') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $isGameRoute ? 'text-blue-600' : 'text-slate-500' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>เล่นเกม</span>
                </a>
                <a href="{{ route('game.leaderboard') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $isLeaderboardRoute ? 'text-violet-700' : 'text-slate-500' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 21h8m-4-4v4m-5-9V5a1 1 0 011-1h8a1 1 0 011 1v7a5 5 0 01-10 0zM5 7h2m10 0h2"/></svg>
                    <span>อันดับ</span>
                </a>
                <a href="{{ route('gacha.index') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $isGachaRoute ? 'text-orange-600' : 'text-slate-500' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 110-4h14a2 2 0 110 4M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
                    <span>กาชา</span>
                </a>
                <a href="{{ route('cards.collection') }}" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold {{ $isCardsRoute ? 'text-emerald-600' : 'text-slate-500' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                    <span>การ์ด</span>
                </a>
            </div>
        </nav>
    </div>

    @stack('scripts')
</body>
</html>
