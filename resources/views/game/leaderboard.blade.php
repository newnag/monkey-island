@extends('game.layout')

@section('title', 'อันดับคะแนน')

@section('content')
<div class="min-h-screen py-8 px-4">
    <div class="max-w-5xl mx-auto">

        <!-- Header -->
        <div class="text-center mb-8 fade-in-up">
            <div class="w-20 h-20 mx-auto mb-4 bg-white border border-slate-200 shadow-sm rounded-3xl flex items-center justify-center">
                <span class="text-4xl">🏆</span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-extrabold text-slate-900 mb-1.5 heading-font">อันดับคะแนน</h1>
            <p class="text-slate-500 text-sm sm:text-base">ผู้เล่นที่ทำคะแนนสูงสุด</p>
        </div>

        <!-- Filters -->
        <div class="card-game rounded-2xl p-5 mb-8 fade-in-up">
            <form method="GET" class="flex flex-col sm:flex-row gap-3 items-end">
                <div class="flex-1 w-full">
                    <label class="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">โหมด</label>
                    <select name="mode" class="w-full px-3 py-2.5 rounded-xl border-2 border-gray-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 text-gray-800 text-sm transition-colors bg-white">
                        <option value="">ทุกโหมด</option>
                        <option value="single" {{ request('mode') === 'single' ? 'selected' : '' }}>เดี่ยว (Single)</option>
                        <option value="mixed" {{ request('mode') === 'mixed' ? 'selected' : '' }}>ผสม (Mixed)</option>
                        <option value="fun" {{ request('mode') === 'fun' ? 'selected' : '' }}>สนุก (Fun)</option>
                        <option value="ranking" {{ request('mode') === 'ranking' ? 'selected' : '' }}>แรงกิ้ง (Ranking)</option>
                    </select>
                </div>
                <div class="flex-1 w-full">
                    <label class="block text-xs font-bold text-gray-500 mb-1 uppercase tracking-wide">วิชา</label>
                    <select name="subject" class="w-full px-3 py-2.5 rounded-xl border-2 border-gray-200 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200 text-gray-800 text-sm transition-colors bg-white">
                        <option value="">ทุกวิชา</option>
                        @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}" {{ request('subject') == $subject->id ? 'selected' : '' }}>
                            {{ $subject->name }}
                        </option>
                        @endforeach
                    </select>
                </div>
                <div class="w-full sm:w-auto">
                    <button type="submit" class="btn-game btn-primary-game w-full sm:w-auto">
                        <span aria-hidden="true" class="inline-block mr-1">🔍</span> ค้นหา
                    </button>
                </div>
            </form>
        </div>

        @if($leaderboards->isNotEmpty())
        <!-- Top 3 Podium -->
        @if($leaderboards->count() >= 3)
        <div class="flex justify-center items-end mb-10 gap-3 sm:gap-4 fade-in-up">
            <!-- 2nd Place -->
            <div class="text-center w-1/3 max-w-[180px]">
                <div class="bg-gradient-to-b from-gray-300 to-gray-500 text-white rounded-2xl p-4 sm:p-5 shadow-xl transform -rotate-1 hover:rotate-0 transition-transform">
                    <div class="text-4xl sm:text-5xl mb-2">🥈</div>
                    <h3 class="text-sm sm:text-base font-bold mb-1 heading-font">อันดับ 2</h3>
                    <p class="text-sm font-semibold text-white/90 truncate">{{ $leaderboards[1]->player->nickname ?? $leaderboards[1]->player->player_code }}</p>
                    <p class="text-xl sm:text-2xl font-extrabold heading-font">{{ number_format($leaderboards[1]->score) }}</p>
                    <p class="text-[10px] sm:text-xs text-white/70">{{ $leaderboards[1]->accuracy }}%</p>
                </div>
            </div>

            <!-- 1st Place -->
            <div class="text-center w-1/3 max-w-[200px]">
                <div class="bg-gradient-to-b from-yellow-300 to-amber-500 text-white rounded-2xl p-5 sm:p-6 shadow-2xl transform scale-105 sm:scale-110">
                    <div class="text-5xl sm:text-6xl mb-2">🏆</div>
                    <h3 class="text-base sm:text-lg font-bold mb-1 heading-font">อันดับ 1</h3>
                    <p class="text-sm sm:text-base font-semibold text-white/90 truncate">{{ $leaderboards[0]->player->nickname ?? $leaderboards[0]->player->player_code }}</p>
                    <p class="text-2xl sm:text-3xl font-extrabold heading-font">{{ number_format($leaderboards[0]->score) }}</p>
                    <p class="text-xs text-white/70">{{ $leaderboards[0]->accuracy }}%</p>
                </div>
            </div>

            <!-- 3rd Place -->
            <div class="text-center w-1/3 max-w-[180px]">
                <div class="bg-gradient-to-b from-orange-400 to-orange-600 text-white rounded-2xl p-4 sm:p-5 shadow-xl transform rotate-1 hover:rotate-0 transition-transform">
                    <div class="text-4xl sm:text-5xl mb-2">🥉</div>
                    <h3 class="text-sm sm:text-base font-bold mb-1 heading-font">อันดับ 3</h3>
                    <p class="text-sm font-semibold text-white/90 truncate">{{ $leaderboards[2]->player->nickname ?? $leaderboards[2]->player->player_code }}</p>
                    <p class="text-xl sm:text-2xl font-extrabold heading-font">{{ number_format($leaderboards[2]->score) }}</p>
                    <p class="text-[10px] sm:text-xs text-white/70">{{ $leaderboards[2]->accuracy }}%</p>
                </div>
            </div>
        </div>
        @endif

        <!-- Full Leaderboard Table -->
        <div class="card-game rounded-2xl overflow-hidden fade-in-up">
            <div class="bg-gradient-to-r from-indigo-500 to-purple-500 p-5">
                <h2 class="text-lg font-bold text-white heading-font flex items-center gap-2">
                    <span aria-hidden="true" class="inline-block mr-1">🏆</span> อันดับคะแนนทั้งหมด
                </h2>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 border-b border-gray-200">
                            <th class="text-left text-gray-600 font-bold px-4 py-3 text-xs uppercase tracking-wide">อันดับ</th>
                            <th class="text-left text-gray-600 font-bold px-4 py-3 text-xs uppercase tracking-wide">ผู้เล่น</th>
                            <th class="text-center text-gray-600 font-bold px-4 py-3 text-xs uppercase tracking-wide">คะแนน</th>
                            <th class="text-center text-gray-600 font-bold px-4 py-3 text-xs uppercase tracking-wide hidden sm:table-cell">ตอบถูก</th>
                            <th class="text-center text-gray-600 font-bold px-4 py-3 text-xs uppercase tracking-wide">แม่นยำ</th>
                            <th class="text-center text-gray-600 font-bold px-4 py-3 text-xs uppercase tracking-wide hidden md:table-cell">เวลา</th>
                            <th class="text-left text-gray-600 font-bold px-4 py-3 text-xs uppercase tracking-wide hidden lg:table-cell">วิชา</th>
                            <th class="text-center text-gray-600 font-bold px-4 py-3 text-xs uppercase tracking-wide hidden sm:table-cell">โหมด</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($leaderboards as $index => $record)
                        <tr class="hover:bg-indigo-50/50 transition-colors {{ $index < 3 ? 'bg-amber-50/60' : '' }}">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-base font-extrabold text-gray-700 heading-font">{{ $index + 1 }}</span>
                                    @if($index === 0)
                                        <span aria-hidden="true" class="inline-block mr-1">👑</span>
                                    @elseif($index === 1)
                                        <span aria-hidden="true" class="inline-block mr-1">🥈</span>
                                    @elseif($index === 2)
                                        <span aria-hidden="true" class="inline-block mr-1">🥉</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-9 h-9 bg-gradient-to-br from-indigo-400 to-purple-500 text-white rounded-full flex items-center justify-center flex-shrink-0">
                                        <span class="text-xs font-bold">
                                            @if($record->player->nickname)
                                                {{ mb_strtoupper(mb_substr($record->player->nickname, 0, 1)) }}
                                            @else
                                                {{ strtoupper(substr($record->player->player_code, 0, 1)) }}
                                            @endif
                                        </span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-gray-800 text-sm truncate">{{ $record->player->nickname ?? $record->player->player_code }}</div>
                                        <div class="text-[10px] text-gray-400">{{ $record->created_at->diffForHumans() }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center px-4 py-3">
                                <span class="text-lg font-extrabold text-indigo-600 heading-font">{{ number_format($record->score) }}</span>
                            </td>
                            <td class="text-center px-4 py-3 hidden sm:table-cell">
                                <span class="font-semibold text-gray-700">{{ $record->correct_answers }}/{{ $record->total_questions }}</span>
                            </td>
                            <td class="text-center px-4 py-3">
                                <div class="inline-flex items-center gap-1">
                                    <div class="w-12 bg-gray-200 rounded-full h-1.5 overflow-hidden">
                                        <div class="h-full rounded-full transition-all duration-500
                                            {{ $record->accuracy >= 80 ? 'bg-green-500' : ($record->accuracy >= 50 ? 'bg-amber-500' : 'bg-red-500') }}"
                                            style="width: {{ $record->accuracy }}%"></div>
                                    </div>
                                    <span class="text-xs font-bold text-gray-600 w-10 text-right">{{ $record->accuracy }}%</span>
                                </div>
                            </td>
                            <td class="text-center px-4 py-3 hidden md:table-cell">
                                <span class="text-gray-600 text-xs">
                                    <span aria-hidden="true" class="inline-block mr-1">⏱️</span>{{ gmdate('i:s', $record->time_used) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 hidden lg:table-cell">
                                <span class="inline-block text-xs font-semibold text-gray-600 bg-gray-100 px-2 py-0.5 rounded-full truncate max-w-[100px]">
                                    {{ $record->subject->name ?? 'วิชาผสม' }}
                                </span>
                            </td>
                            <td class="text-center px-4 py-3 hidden sm:table-cell">
                                @php
                                $modeConfig = [
                                    'single' => ['label' => 'เดี่ยว', 'color' => 'bg-blue-100 text-blue-700'],
                                    'mixed' => ['label' => 'ผสม', 'color' => 'bg-purple-100 text-purple-700'],
                                    'fun' => ['label' => 'สนุก', 'color' => 'bg-green-100 text-green-700'],
                                    'ranking' => ['label' => 'แรงกิ้ง', 'color' => 'bg-amber-100 text-amber-700']
                                ];
                                $config = $modeConfig[$record->mode] ?? ['label' => $record->mode, 'color' => 'bg-gray-100 text-gray-600'];
                                @endphp
                                <span class="inline-block text-xs font-bold px-2 py-0.5 rounded-full {{ $config['color'] }}">
                                    {{ $config['label'] }}
                                </span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @else
        <!-- No Records -->
        <div class="card-game rounded-2xl p-12 text-center fade-in-up">
            <div class="w-20 h-20 mx-auto mb-4 bg-gray-100 rounded-full flex items-center justify-center">
                <span class="text-4xl">🏆</span>
            </div>
            <h3 class="text-xl font-bold text-gray-600 mb-2 heading-font">ยังไม่มีข้อมูลอันดับ</h3>
            <p class="text-gray-400 text-sm mb-6">เป็นคนแรกที่จะขึ้นอันดับกันเถอะ!</p>
            <a href="{{ route('game.index') }}" class="btn-game btn-primary-game btn-lg">
                <span aria-hidden="true" class="inline-block mr-1">▶</span> เริ่มเล่นเกม
            </a>
        </div>
        @endif

        <!-- Action Buttons -->
        <div class="text-center mt-8 fade-in-up">
            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                <a href="{{ route('game.index') }}" class="btn-game btn-ghost-game btn-lg">
                    <span aria-hidden="true" class="inline-block mr-1">🎮</span> เล่นเกม
                </a>
                <button onclick="window.location.reload()" class="btn-game btn-ghost-game btn-lg">
                    <span aria-hidden="true" class="inline-block mr-1">↻</span> รีเฟรช
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
