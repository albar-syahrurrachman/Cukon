<!-- FAQ Section -->
<section id="faq" class="py-24 bg-[#FAFAF7] border-t border-[#D2CCBD]/50">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-16">
            <h2 class="text-[clamp(32px,4vw,42px)] font-serif font-medium text-[#15171B] mb-4 tracking-[-0.02em] leading-tight">Pertanyaan Umum</h2>
            <p class="text-[#5B5E66] text-[16.5px] max-w-2xl mx-auto">Temukan jawaban seputar layanan, keamanan, dan standar CUKON.</p>
        </div>
        
        <div class="space-y-4" x-data="{ active: null }">
            <!-- FAQ Item 1 -->
            <div class="bg-white border border-[#D2CCBD] rounded-[14px] overflow-hidden transition-all duration-300"
                 :class="active === 1 ? 'ring-[3px] ring-[#C89B4C]/[0.12] border-[#C89B4C] shadow-lg shadow-[#15171B]/[0.03]' : 'hover:border-[#A9782F]/50 hover:shadow-md hover:shadow-[#15171B]/[0.02]'">
                <button @click="active = active === 1 ? null : 1" class="w-full flex items-start sm:items-center justify-between p-6 sm:px-8 text-left focus:outline-none cursor-pointer">
                    <span class="font-sans font-semibold text-[16px] sm:text-[17px] text-[#15171B] leading-tight pr-4">Bagaimana cara memesan layanan CUKON?</span>
                    <span class="shrink-0 mt-0.5 sm:mt-0 flex items-center justify-center w-[28px] h-[28px] rounded-full border transition-all duration-300"
                          :class="active === 1 ? 'bg-[#15171B] border-[#15171B] text-[#F3F1EC]' : 'text-[#9096A0] bg-white border-[#D2CCBD]'">
                        <svg class="w-4 h-4 transition-transform duration-300" :class="active === 1 ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                </button>
                <div x-show="active === 1" 
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-[-10px]"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display: none;">
                    <div class="p-6 sm:px-8 pt-0 text-[15px] text-[#5B5E66] leading-relaxed">
                        Cukup daftar atau masuk ke dalam aplikasi, pilih lokasi penjemputan Anda, lalu tunggu mitra Barber kami menerima pesanan. Barber kami akan segera menuju ke lokasi Anda setelah menerima notifikasi dari sistem pusat.
                    </div>
                </div>
            </div>

            <!-- FAQ Item 2 -->
            <div class="bg-white border border-[#D2CCBD] rounded-[14px] overflow-hidden transition-all duration-300"
                 :class="active === 2 ? 'ring-[3px] ring-[#C89B4C]/[0.12] border-[#C89B4C] shadow-lg shadow-[#15171B]/[0.03]' : 'hover:border-[#A9782F]/50 hover:shadow-md hover:shadow-[#15171B]/[0.02]'">
                <button @click="active = active === 2 ? null : 2" class="w-full flex items-start sm:items-center justify-between p-6 sm:px-8 text-left focus:outline-none cursor-pointer">
                    <span class="font-sans font-semibold text-[16px] sm:text-[17px] text-[#15171B] leading-tight pr-4">Apakah alat cukur dijamin steril?</span>
                    <span class="shrink-0 mt-0.5 sm:mt-0 flex items-center justify-center w-[28px] h-[28px] rounded-full border transition-all duration-300"
                          :class="active === 2 ? 'bg-[#15171B] border-[#15171B] text-[#F3F1EC]' : 'text-[#9096A0] bg-white border-[#D2CCBD]'">
                        <svg class="w-4 h-4 transition-transform duration-300" :class="active === 2 ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                </button>
                <div x-show="active === 2" 
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-[-10px]"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display: none;">
                    <div class="p-6 sm:px-8 pt-0 text-[15px] text-[#5B5E66] leading-relaxed">
                        Tentu. Kami menerapkan protokol SOP sterilisasi yang ketat. Setiap mitra Barber diwajibkan untuk mensterilkan peralatannya dengan disinfektan medis sebelum berangkat dan harus menyetujui "Checklist SOP" pada aplikasinya.
                    </div>
                </div>
            </div>

            <!-- FAQ Item 3 -->
            <div class="bg-white border border-[#D2CCBD] rounded-[14px] overflow-hidden transition-all duration-300"
                 :class="active === 3 ? 'ring-[3px] ring-[#C89B4C]/[0.12] border-[#C89B4C] shadow-lg shadow-[#15171B]/[0.03]' : 'hover:border-[#A9782F]/50 hover:shadow-md hover:shadow-[#15171B]/[0.02]'">
                <button @click="active = active === 3 ? null : 3" class="w-full flex items-start sm:items-center justify-between p-6 sm:px-8 text-left focus:outline-none cursor-pointer">
                    <span class="font-sans font-semibold text-[16px] sm:text-[17px] text-[#15171B] leading-tight pr-4">Bagaimana jika saya ingin membatalkan order?</span>
                    <span class="shrink-0 mt-0.5 sm:mt-0 flex items-center justify-center w-[28px] h-[28px] rounded-full border transition-all duration-300"
                          :class="active === 3 ? 'bg-[#15171B] border-[#15171B] text-[#F3F1EC]' : 'text-[#9096A0] bg-white border-[#D2CCBD]'">
                        <svg class="w-4 h-4 transition-transform duration-300" :class="active === 3 ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                </button>
                <div x-show="active === 3" 
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-[-10px]"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display: none;">
                    <div class="p-6 sm:px-8 pt-0 text-[15px] text-[#5B5E66] leading-relaxed">
                        Jika dibatalkan sebelum Barber menuju ke lokasi Anda, maka dana pada sistem dompet akan dikembalikan 100% secara utuh. Jika Barber sudah berada di perjalanan, Anda akan dikenakan biaya kompensasi pembatalan yang secara otomatis dipotong dari saldo dompet Anda.
                    </div>
                </div>
            </div>

            <!-- FAQ Item 4 -->
            <div class="bg-white border border-[#D2CCBD] rounded-[14px] overflow-hidden transition-all duration-300"
                 :class="active === 4 ? 'ring-[3px] ring-[#C89B4C]/[0.12] border-[#C89B4C] shadow-lg shadow-[#15171B]/[0.03]' : 'hover:border-[#A9782F]/50 hover:shadow-md hover:shadow-[#15171B]/[0.02]'">
                <button @click="active = active === 4 ? null : 4" class="w-full flex items-start sm:items-center justify-between p-6 sm:px-8 text-left focus:outline-none cursor-pointer">
                    <span class="font-sans font-semibold text-[16px] sm:text-[17px] text-[#15171B] leading-tight pr-4">Bolehkah dicukur di dalam kamar tidur?</span>
                    <span class="shrink-0 mt-0.5 sm:mt-0 flex items-center justify-center w-[28px] h-[28px] rounded-full border transition-all duration-300"
                          :class="active === 4 ? 'bg-[#15171B] border-[#15171B] text-[#F3F1EC]' : 'text-[#9096A0] bg-white border-[#D2CCBD]'">
                        <svg class="w-4 h-4 transition-transform duration-300" :class="active === 4 ? 'rotate-45' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    </span>
                </button>
                <div x-show="active === 4" 
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-[-10px]"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     style="display: none;">
                    <div class="p-6 sm:px-8 pt-0 text-[15px] text-[#5B5E66] leading-relaxed">
                        Mohon maaf, demi menjaga standar operasional kebersihan serta norma etika, pelanggan wajib menyiapkan area potong di luar kamar tidur (seperti garasi, teras, atau ruang tamu). Pelanggaran atas SOP ini berhak membuat Barber membatalkan pesanan.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>