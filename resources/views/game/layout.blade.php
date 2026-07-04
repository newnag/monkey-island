<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Monkey Island') }} - Online Quiz Game</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=nunito:400,500,600,700,800,900|fredoka:400,500,600,700&display=swap" rel="stylesheet" />
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    @stack('styles')

    {{-- Shared game theme (gradient background, glass cards, buttons, timer,
         fade-in-up/floating-particle keyframes) now lives in
         resources/css/animations.css, loaded globally via @vite above. --}}
</head>
<body class="font-sans antialiased">
    <div class="game-container">
        <!-- Floating decorative particles -->
        <div class="floating-particle bg-white w-3 h-3" style="top:10%; left:5%; animation: float1 8s ease-in-out infinite;"></div>
        <div class="floating-particle bg-white w-2 h-2" style="top:30%; left:90%; animation: float2 10s ease-in-out infinite;"></div>
        <div class="floating-particle bg-yellow-300 w-4 h-4" style="top:70%; left:15%; animation: float3 12s ease-in-out infinite;"></div>
        <div class="floating-particle bg-white w-2 h-2" style="top:85%; left:80%; animation: float1 9s ease-in-out infinite;"></div>
        <div class="floating-particle bg-pink-300 w-3 h-3" style="top:50%; left:50%; animation: float2 7s ease-in-out infinite;"></div>

        <!-- Navigation -->
        <nav class="game-nav sticky top-0 z-50">
            <div class="max-w-6xl mx-auto px-4 py-3">
                <div class="flex items-center justify-between">
                    <!-- Logo -->
                    <a href="{{ route('home') }}" class="flex items-center gap-2 text-white no-underline">
                        <span class="text-2xl">🐵</span>
                        <span class="text-lg font-extrabold heading-font hidden sm:inline tracking-wide">Monkey Island</span>
                    </a>

                    <!-- Nav Links -->
                    <div class="flex items-center gap-1 sm:gap-2 text-sm">
                        <a href="{{ route('game.index') }}" class="px-3 py-1.5 rounded-full hover:bg-white/10 transition flex items-center gap-1.5">
                            <i class="fas fa-gamepad text-xs"></i>
                            <span class="hidden sm:inline">เล่นเกม</span>
                        </a>
                        <a href="{{ route('game.leaderboard') }}" class="px-3 py-1.5 rounded-full hover:bg-white/10 transition flex items-center gap-1.5">
                            <i class="fas fa-trophy text-xs"></i>
                            <span class="hidden sm:inline">อันดับ</span>
                        </a>
                        <a href="{{ route('gacha.index') }}" class="px-3 py-1.5 rounded-full hover:bg-white/10 transition flex items-center gap-1.5">
                            <i class="fas fa-gift text-xs"></i>
                            <span class="hidden sm:inline">กาชา</span>
                        </a>
                        <a href="{{ route('cards.collection') }}" class="px-3 py-1.5 rounded-full hover:bg-white/10 transition flex items-center gap-1.5">
                            <i class="fas fa-folder-open text-xs"></i>
                            <span class="hidden sm:inline">การ์ด</span>
                        </a>
                        @if(request()->cookie('player_nickname'))
                            <span class="hidden sm:inline text-white/40 mx-1">|</span>
                            <a href="{{ route('player.edit-nickname') }}" class="text-white/90 text-xs sm:text-sm font-semibold px-2.5 py-1 bg-white/10 rounded-full hover:bg-white/20 transition flex items-center gap-1.5">
                                <i class="fas fa-user-circle text-xs"></i>
                                <span>{{ request()->cookie('player_nickname') }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        </nav>

        @yield('content')

        <!-- Footer -->
        <footer class="text-center py-6 text-white/40 text-xs">
            <p>🐵 Monkey Island Quiz &copy; {{ date('Y') }}</p>
        </footer>
    </div>

    {{-- Legacy window.gameHelpers (unused since the Alpine.js question-page
         rewrite — see public/js/game-legacy-helpers.js for details) moved
         out of this inline <script> as-is. --}}
    <script src="{{ asset('js/game-legacy-helpers.js') }}"></script>

    @stack('scripts')
</body>
</html>
