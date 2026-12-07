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
                           aria-label="Download CUKON di Google Play Store"
                           class="group inline-flex items-center gap-3 rounded-2xl bg-[#141414] hover:bg-[#1C1C1C] border border-white/15 hover:border-[#D4AF37]/60 px-4 py-2.5 shadow-md transition-all duration-200">
                            <svg class="w-6 h-6 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M3.61 1.814L13.793 12 3.61 22.186a1.75 1.75 0 0 1-.61-1.34V3.154c0-.52.23-1.01.61-1.34z"/>
                                <path fill="#34A853" d="M17.163 8.63L13.793 12l3.37 3.37 3.803-2.164a1.39 1.39 0 0 0 0-2.412L17.163 8.63z"/>
                                <path fill="#FBBC05" d="M3.61 22.186L13.793 12l3.37 3.37-11.9 6.774c-.57.324-1.23.302-1.653.042z"/>
                                <path fill="#EA4335" d="M17.163 8.63L5.263 1.856c-.423-.26-1.083-.282-1.653.042L13.793 12l3.37-3.37z"/>
                            </svg>
                            <div class="flex flex-col leading-tight text-left">
                                <span x-show="currentLang === 'id'" x-cloak class="text-[9.5px] uppercase tracking-[0.14em] text-white/60 font-medium">Tersedia di</span>
                                <span x-show="currentLang === 'en'" x-cloak class="text-[9.5px] uppercase tracking-[0.14em] text-white/60 font-medium">Get it on</span>
                                <span class="text-[14.5px] font-semibold text-white group-hover:text-[#D4AF37] transition-colors">Google Play</span>
                            </div>
                        </a>
                    </div>
                </div>
