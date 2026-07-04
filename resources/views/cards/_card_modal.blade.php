{{-- Card Detail Modal - Include this in any page that needs card preview --}}

<!-- Card Modal Overlay -->
<div id="card-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4">
    <!-- Backdrop -->
    <div id="modal-backdrop" class="absolute inset-0 bg-black/70 backdrop-blur-sm" onclick="closeCardModal()"></div>

    <!-- Modal Content -->
    <div id="modal-content" class="relative z-10 w-full max-w-sm transform transition-all duration-300 scale-95 opacity-0">
        <!-- Card Wrapper with rarity border -->
        <div id="modal-card-wrapper" class="rounded-3xl p-[3px] shadow-2xl">
            <div class="bg-gray-900 rounded-3xl overflow-hidden">

                <!-- Shine overlay for epic/legendary -->
                <div id="modal-shine" class="absolute inset-0 pointer-events-none rounded-3xl overflow-hidden hidden">
                    <div class="shine-beam"></div>
                </div>

                <!-- Image Section -->
                <div class="relative">
                    <img id="modal-image" src="" alt="" class="w-full h-72 object-cover">

                    <!-- Rarity Badge -->
                    <div class="absolute top-4 right-4">
                        <span id="modal-rarity-badge" class="px-4 py-1.5 rounded-full text-sm font-bold text-white shadow-lg backdrop-blur-sm"></span>
                    </div>

                    <!-- Close Button -->
                    <button onclick="closeCardModal()" class="absolute top-4 left-4 w-9 h-9 flex items-center justify-center bg-black/50 hover:bg-black/70 text-white rounded-full transition text-lg">
                        ✕
                    </button>

                    <!-- Owned badge -->
                    <div id="modal-owned-badge" class="absolute bottom-4 right-4 hidden">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-green-500 text-white shadow">✓ มีแล้ว</span>
                    </div>

                    <!-- Quantity badge -->
                    <div id="modal-quantity-badge" class="absolute bottom-4 left-4 hidden">
                        <span id="modal-quantity-text" class="px-3 py-1 rounded-full text-xs font-bold bg-black/60 text-white shadow backdrop-blur-sm"></span>
                    </div>

                    <!-- Gradient overlay bottom -->
                    <div id="modal-gradient" class="absolute bottom-0 left-0 right-0 h-24 pointer-events-none"></div>
                </div>

                <!-- Info Section -->
                <div class="p-5">
                    <!-- Stars for rarity -->
                    <div id="modal-stars" class="flex gap-1 mb-3"></div>

                    <h2 id="modal-name" class="text-2xl font-bold text-white mb-2"></h2>
                    <p id="modal-description" class="text-gray-300 text-sm leading-relaxed mb-4"></p>

                    <!-- Stats row -->
                    <div class="flex gap-3">
                        <div class="flex-1 bg-white/10 rounded-xl p-3 text-center">
                            <div id="modal-rarity-icon" class="text-2xl mb-1"></div>
                            <div id="modal-rarity-label" class="text-xs text-gray-400">ระดับ</div>
                            <div id="modal-rarity-name" class="text-sm font-bold text-white"></div>
                        </div>
                        <div class="flex-1 bg-white/10 rounded-xl p-3 text-center">
                            <div class="text-2xl mb-1">🎲</div>
                            <div class="text-xs text-gray-400">โอกาส</div>
                            <div id="modal-drop-rate" class="text-sm font-bold text-white"></div>
                        </div>
                        <div id="modal-obtained-box" class="flex-1 bg-white/10 rounded-xl p-3 text-center hidden">
                            <div class="text-2xl mb-1">📅</div>
                            <div class="text-xs text-gray-400">ได้รับ</div>
                            <div id="modal-obtained-at" class="text-xs font-bold text-white leading-tight"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Modal CSS (rarity borders/glow, shine effect, stars) moved to
     resources/css/animations.css (T4.7) — loaded globally via @vite. --}}

<script src="{{ asset('js/card-modal.js') }}"></script>
