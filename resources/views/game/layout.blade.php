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

    <style>
        :root {
            --color-primary: #6366f1;
            --color-primary-dark: #4f46e5;
            --color-secondary: #f59e0b;
            --color-accent: #10b981;
            --color-danger: #ef4444;
            --color-surface: rgba(255, 255, 255, 0.92);
            --color-surface-hover: rgba(255, 255, 255, 0.97);
            --shadow-card: 0 4px 24px rgba(0, 0, 0, 0.08), 0 1px 3px rgba(0, 0, 0, 0.06);
            --shadow-card-hover: 0 12px 40px rgba(0, 0, 0, 0.12), 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        * {
            font-family: 'Nunito', 'Figtree', sans-serif;
        }

        h1, h2, h3, .heading-font {
            font-family: 'Fredoka', sans-serif;
        }

        .game-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #f5576c 75%, #fda085 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            position: relative;
        }

        .game-container::before {
            content: '';
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: 
                radial-gradient(circle at 20% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 255, 255, 0.08) 0%, transparent 50%),
                radial-gradient(circle at 50% 50%, rgba(0, 0, 0, 0.05) 0%, transparent 70%);
            pointer-events: none;
            z-index: 0;
        }

        .game-container > * {
            position: relative;
            z-index: 1;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Glass card - light version */
        .card-game {
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            background: var(--color-surface);
            border: 1px solid rgba(255, 255, 255, 0.4);
            box-shadow: var(--shadow-card);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .card-game:hover {
            box-shadow: var(--shadow-card-hover);
        }

        /* Glass card - dark version */
        .card-game-dark {
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            background: rgba(15, 23, 42, 0.75);
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }

        /* Navigation */
        .game-nav {
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            background: rgba(255, 255, 255, 0.12);
            border-bottom: 1px solid rgba(255, 255, 255, 0.18);
        }

        .game-nav a {
            color: rgba(255, 255, 255, 0.85);
            transition: all 0.2s ease;
            font-weight: 600;
        }

        .game-nav a:hover {
            color: white;
            text-shadow: 0 0 12px rgba(255, 255, 255, 0.3);
        }

        /* Option buttons */
        .option-button {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: var(--color-surface);
        }

        .option-button:hover {
            background: var(--color-surface-hover);
            transform: translateY(-2px);
            box-shadow: var(--shadow-card-hover);
        }

        .correct-answer {
            background: rgba(34, 197, 94, 0.95) !important;
            color: white !important;
            box-shadow: 0 0 24px rgba(34, 197, 94, 0.4);
        }

        .wrong-answer {
            background: rgba(239, 68, 68, 0.95) !important;
            color: white !important;
            box-shadow: 0 0 24px rgba(239, 68, 68, 0.4);
        }

        /* Helper buttons */
        .helper-button {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
        }

        .helper-button:hover:not(:disabled) {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.05);
        }

        .helper-button:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        /* Timer animation */
        .timer {
            background: linear-gradient(45deg, #ff6b6b, #ffa500);
            background-size: 200% 200%;
            animation: gradient 2s ease infinite;
        }

        @keyframes gradient {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .pulse {
            animation: pulse 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.05); opacity: 0.85; }
        }

        /* Reusable button system */
        .btn-game {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            font-weight: 700;
            border-radius: 9999px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.1);
            text-decoration: none;
            font-size: 0.95rem;
            cursor: pointer;
            border: none;
        }

        .btn-game:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }

        .btn-game:active { transform: translateY(0); }
        .btn-game:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

        .btn-primary-game { background: linear-gradient(135deg, #6366f1, #4f46e5); color: white; }
        .btn-secondary-game { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
        .btn-success-game { background: linear-gradient(135deg, #10b981, #059669); color: white; }
        .btn-danger-game { background: linear-gradient(135deg, #ef4444, #dc2626); color: white; }
        .btn-ghost-game { background: rgba(255, 255, 255, 0.18); color: white; border: 2px solid rgba(255, 255, 255, 0.25); }
        .btn-ghost-game:hover { background: rgba(255, 255, 255, 0.28); }
        .btn-outline-game { background: white; color: #374151; border: 2px solid #e5e7eb; }
        .btn-outline-game:hover { border-color: #d1d5db; background: #f9fafb; }
        .btn-lg { padding: 1rem 2rem; font-size: 1.1rem; }

        /* Section fade-in animation */
        .fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .fade-in-up:nth-child(2) { animation-delay: 0.08s; }
        .fade-in-up:nth-child(3) { animation-delay: 0.16s; }
        .fade-in-up:nth-child(4) { animation-delay: 0.24s; }
        .fade-in-up:nth-child(5) { animation-delay: 0.32s; }

        /* Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: rgba(0, 0, 0, 0.05); }
        ::-webkit-scrollbar-thumb { background: rgba(0, 0, 0, 0.15); border-radius: 999px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(0, 0, 0, 0.25); }

        /* Floating particles */
        .floating-particle {
            position: fixed;
            border-radius: 50%;
            pointer-events: none;
            opacity: 0.12;
            z-index: 0;
        }

        @keyframes float1 {
            0%, 100% { transform: translateY(0) translateX(0); }
            25% { transform: translateY(-20px) translateX(10px); }
            50% { transform: translateY(-10px) translateX(-5px); }
            75% { transform: translateY(-25px) translateX(8px); }
        }
        @keyframes float2 {
            0%, 100% { transform: translateY(0) translateX(0); }
            33% { transform: translateY(-15px) translateX(-12px); }
            66% { transform: translateY(-30px) translateX(6px); }
        }
        @keyframes float3 {
            0%, 100% { transform: translateY(0) translateX(0); }
            50% { transform: translateY(-20px) translateX(-15px); }
        }
    </style>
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

    <script>
        // Global game functions
        window.gameHelpers = {
            fiftyFifty: function() {
                const correctAnswer = window.currentQuestion?.correct_answer;
                const options = ['a', 'b', 'c', 'd'];
                const wrongOptions = options.filter(opt => opt !== correctAnswer);
                const toHide = wrongOptions.sort(() => Math.random() - 0.5).slice(0, 2);
                
                toHide.forEach(option => {
                    const button = document.querySelector(`[data-answer="${option}"]`);
                    if (button) {
                        button.style.opacity = '0.3';
                        button.disabled = true;
                    }
                });
                
                document.getElementById('helper-fifty-fifty').disabled = true;
                this.markHelperUsed('fifty_fifty');
            },
            
            askAudience: function() {
                const correctAnswer = window.currentQuestion?.correct_answer;
                const options = ['a', 'b', 'c', 'd'];
                const correctPercent = Math.floor(Math.random() * 30) + 40;
                const remaining = 100 - correctPercent;
                const wrongPercents = [];
                
                options.forEach(opt => {
                    if (opt === correctAnswer) {
                        wrongPercents.push(correctPercent);
                    } else {
                        wrongPercents.push(Math.floor(Math.random() * (remaining / 3)));
                    }
                });
                
                let pollHtml = '<div class="bg-white p-4 rounded-lg mb-4"><h3 class="font-bold mb-2 text-gray-800">👥 ผลโหวตจากผู้ชม</h3>';
                options.forEach((opt, index) => {
                    pollHtml += `<div class="flex items-center mb-1">
                        <span class="w-8 text-gray-700">${opt.toUpperCase()}:</span>
                        <div class="flex-1 bg-gray-200 rounded-full h-4 ml-2">
                            <div class="bg-indigo-500 h-4 rounded-full transition-all duration-500" style="width: ${wrongPercents[index]}%"></div>
                        </div>
                        <span class="ml-2 w-12 text-right text-gray-700">${wrongPercents[index]}%</span>
                    </div>`;
                });
                pollHtml += '</div>';
                
                document.getElementById('audience-poll').innerHTML = pollHtml;
                document.getElementById('helper-ask-audience').disabled = true;
                this.markHelperUsed('ask_audience');
            },
            
            extraTime: function() {
                if (window.gameTimer) {
                    window.timeLeft += 30;
                    document.getElementById('time-display').textContent = window.timeLeft;
                }
                document.getElementById('helper-extra-time').disabled = true;
                this.markHelperUsed('extra_time');
            },
            
            skipQuestion: function() {
                if (confirm('คุณแน่ใจหรือไม่ที่จะข้ามข้อนี้? (จะไม่ได้คะแนนสำหรับข้อนี้)')) {
                    document.getElementById('helper-skip').disabled = true;
                    this.markHelperUsed('skip');
                    this.nextQuestion();
                }
            },
            
            markHelperUsed: function(helper) {
                if (!window.helpersUsed) window.helpersUsed = [];
                window.helpersUsed.push(helper);
            },
            
            nextQuestion: function() {
                if (window.nextQuestionCallback) window.nextQuestionCallback();
            }
        };
    </script>

    @stack('scripts')
</body>
</html>
