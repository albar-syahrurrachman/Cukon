                <!-- KOLOM 4: DIDUKUNG OLEH (3 COLS) - CLEAN STYLE -->
                <div class="md:col-span-12 lg:col-span-3">
                    <h4 class="text-[12px] font-bold text-white uppercase tracking-[0.2em] mb-4 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#D4AF37] inline-block shrink-0"></span>
                        <span x-show="currentLang === 'id'" x-cloak>DIDUKUNG OLEH</span>
                        <span x-show="currentLang === 'en'" x-cloak>SUPPORTED BY</span>
                    </h4>

                    <div class="flex flex-col items-start gap-3">
                        <a href="javascript:void(0)" 
                           class="inline-block rounded-2xl bg-white px-5 py-3 shadow-md cursor-default select-none transition-all"
                           title="COGLINE - Line of Future">
                            <img src="/assets/logo-cogline.png" alt="COGLINE - Line of Future" class="h-7 sm:h-8 w-auto object-contain">
                        </a>

                        <a href="https://play.google.com/store/apps/details?id=com.coglinetech.cukon"
                           target="_blank"
                           rel="noopener noreferrer"
                           aria-label="Temukan CUKON di Google Play"
                           class="inline-block rounded-2xl overflow-hidden border border-white/15 hover:border-[#D4AF37]/70 shadow-md transition-all duration-200 hover:scale-[1.02]">
                            <img src="/assets/google-play-badge.png" alt="Temukan di Google Play" class="h-12 sm:h-[52px] w-auto object-contain block">
                        </a>
                    </div>
                </div>
