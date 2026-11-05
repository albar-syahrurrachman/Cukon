@extends('admin.layout')

@section('title', 'Dashboard — CUKON Admin')
@section('page-title', 'Dashboard')

@section('content')
<style>
    .dash-grid { display: grid; grid-template-columns: 1fr; gap: 16px; margin-bottom: 24px; }
    @media (min-width: 1024px) {
        .dash-grid { grid-template-columns: 1fr 1fr !important; }
    }
    .dash-grid .grid-inner { display: grid; grid-template-columns: 1fr; gap: 16px; }
    @media (min-width: 1024px) {
        .dash-grid .grid-inner { grid-template-columns: 1fr 1fr !important; }
    }
</style>
<div x-data="dashboardManager()" x-init="init()">
    <!-- KPI Grid -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div>
                <div class="kpi-value" x-text="formatMoney(kpi.today_revenue)">Rp 0</div>
                <div class="kpi-label">Pendapatan Hari Ini</div>
            </div>
            <div class="kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="20" height="12" x="2" y="6" rx="2"/>
                    <circle cx="12" cy="12" r="2"/>
                    <path d="M6 12h.01M18 12h.01"/>
                </svg>
            </div>
        </div>

        <div class="kpi-card">
            <div>
                <div class="kpi-value" x-text="kpi.today_orders">0</div>
                <div class="kpi-label">Pesanan Hari Ini</div>
            </div>
            <div class="kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                    <path d="M15 2H9a1 1 0 0 0-1 1v2a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V3a1 1 0 0 0-1-1Z"/>
                    <path d="M12 11h4M12 16h4M8 11h.01M8 16h.01"/>
                </svg>
            </div>
        </div>

        <div class="kpi-card">
            <div>
                <div class="kpi-value" x-text="kpi.active_orders">0</div>
                <div class="kpi-label">Pesanan Aktif</div>
            </div>
            <div class="kpi-icon">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                </svg>
            </div>
        </div>

        <div class="kpi-card">
            <div>
                <div class="kpi-value" style="color:#B8862E;" x-text="formatMoney(kpi.unsettled_fee)">Rp 0</div>
                <div class="kpi-label">Kas Dipegang Pegawai</div>
            </div>
            <div class="kpi-icon" style="background: rgba(184,134,46,0.12);">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#B8862E" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/>
                    <path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>
                </svg>
            </div>
        </div>
    </div>

    <div class="dash-grid">
        <!-- Peta Live Barber -->
        <div class="card">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <div style="display:flex;align-items:center;gap:12px;">
                    <h3>Pegawai Online (Live Maps)</h3>
                    <span :class="barbersOnline > 0 ? 'badge badge-success' : 'badge badge-neutral'"
                          x-text="barbersOnline + ' Online'">0 Online</span>
                </div>
                <button type="button" class="btn btn-secondary btn-sm" @click="toggleFullscreen()" style="display:flex;align-items:center;gap:6px;padding:10px 14px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>
                    Full Screen
                </button>
            </div>
            <div class="card-body" style="padding:12px;">
                <div id="mapWrapper" style="position:relative; width:100%; height:320px; border-radius:10px; overflow:hidden; border:1px solid #E5E5E7; background:#E5E5E7;">
                    <div id="barberMap" style="height:100%; width:100%; z-index:1;"></div>
                    <!-- Tombol Exit Fullscreen -->
                    <button id="exitFullscreenBtn" type="button" class="btn btn-secondary btn-sm" 
                            style="display:none; position:absolute; top:12px; right:12px; z-index:9999; background:#FFF; color:#1A1A1D; box-shadow:0 2px 8px rgba(0,0,0,0.15); align-items:center; gap:6px;" 
                            @click="toggleFullscreen()">
                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3"/></svg>
                        Tutup Fullscreen
                    </button>
                </div>
            </div>
        </div>

        <!-- Status Ringkasan -->
        <div class="card">
            <div class="card-header">
                <h3>Ringkasan Status</h3>
            </div>
            <div class="card-body">
                <div class="grid-inner">
                    <div style="text-align:center;padding:12px;background:#F7F7F8;border-radius:10px;">
                        <div style="font-size:24px;font-weight:700;color:#E08A2E;" x-text="statusSummary.searching">0</div>
                        <div style="font-size:12px;color:#9A9CA3;margin-top:4px;">Mencari</div>
                    </div>
                    <div style="text-align:center;padding:12px;background:#F7F7F8;border-radius:10px;">
                        <div style="font-size:24px;font-weight:700;color:#3B7DDB;" x-text="(statusSummary.accepted || 0) + (statusSummary.in_progress || 0) + (statusSummary.on_the_way || 0)">0</div>
                        <div style="font-size:12px;color:#9A9CA3;margin-top:4px;">Berjalan</div>
                    </div>
                    <div style="text-align:center;padding:12px;background:#F7F7F8;border-radius:10px;">
                        <div style="font-size:24px;font-weight:700;color:#2E9E5B;" x-text="statusSummary.completed">0</div>
                        <div style="font-size:12px;color:#9A9CA3;margin-top:4px;">Selesai</div>
                    </div>
                    <div style="text-align:center;padding:12px;background:#F7F7F8;border-radius:10px;">
                        <div style="font-size:24px;font-weight:700;color:#D64545;" x-text="statusSummary.canceled">0</div>
                        <div style="font-size:12px;color:#9A9CA3;margin-top:4px;">Dibatalkan</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Pesanan Terbaru -->
    <div class="card">
        <div class="card-header">
            <h3>Pesanan Terbaru</h3>
            <a href="{{ route('admin.orders') }}" class="btn btn-secondary btn-sm">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding:0;">
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Pelanggan</th>
                            <th>Layanan</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="o in recentOrders.slice(0, 5)" :key="o.id">
                            <tr>
                                <td style="font-weight:600;" x-text="'#' + String(o.id).padStart(7, '0')"></td>
                                <td x-text="o.customer?.name || '-'"></td>
                                <td x-text="(o.items || []).map(i => i.service_name).join(', ').slice(0, 30)"></td>
                                <td style="font-weight:600;" x-text="formatMoney(o.total_price)"></td>
                                <td x-html="getStatusBadge(o.status)"></td>
                                <td style="font-size:13px;color:#6B6E76;" x-text="formatDate(o.created_at)"></td>
                            </tr>
                        </template>
                        <tr x-show="recentOrders.length === 0">
                            <td colspan="6" style="text-align:center;color:#9A9CA3;padding:32px;">
                                <div class="empty-state">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                    <h4>Belum ada pesanan</h4>
                                    <p>Data pesanan akan muncul setelah ada transaksi.</p>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('dashboardManager', () => ({
        kpi: { today_revenue: 0, today_orders: 0, active_orders: 0, unsettled_fee: 0 },
        statusSummary: { searching: 0, accepted: 0, on_the_way: 0, in_progress: 0, completed: 0, canceled: 0 },
        barbersOnline: 0,
        onlineBarbers: [],
        recentOrders: [],
        map: null,
        markersGroup: null,
        mapMarkers: new Map(),
        dashboardSyncTimer: null,
        dashboardSyncInFlight: false,

        async init() {
            await this.fetchDashboard();
            this.initMap();
            this.listenEcho();
            this.dashboardSyncTimer = window.setInterval(() => {
                this.fetchDashboard({ silent: true });
            }, 5000);

            // Listen for fullscreen change to toggle button and invalidate map size
            document.addEventListener('fullscreenchange', () => {
                const btn = document.getElementById('exitFullscreenBtn');
                if (document.fullscreenElement) {
                    if (btn) btn.style.display = 'flex';
                } else {
                    if (btn) btn.style.display = 'none';
                }
                // Paksa Leaflet merender ulang ukuran agar peta mengisi seluruh layar
                if (this.map) {
                    setTimeout(() => {
                        this.map.invalidateSize();
                    }, 200);
                }
            });
        },

        destroy() {
            window.clearInterval(this.dashboardSyncTimer);
        },

        initMap() {
            if (!window.L || document.getElementById('barberMap')._leaflet_id) return;

            this.map = L.map('barberMap', {
                center: [-7.1350, 108.2750],
                zoom: 12,
                zoomControl: true
            });

            // Google Maps Tile Layer
            L.tileLayer('http://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
                maxZoom: 20,
                subdomains: ['mt0', 'mt1', 'mt2', 'mt3'],
                attribution: '&copy; <a href="https://maps.google.com/">Google</a>'
            }).addTo(this.map);

            this.markersGroup = L.layerGroup().addTo(this.map);
            this.renderMapMarkers();
        },

        renderMapMarkers(fitBounds = true) {
            if (!this.map || !this.markersGroup) return;
            const activeMarkerIds = new Set();

            // Custom Gold Barber Marker Icon
            const barberIcon = L.divIcon({
                className: 'custom-barber-marker',
                html: `<div style="background:#B8862E;color:#FFF;border-radius:50%;width:34px;height:34px;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 8px rgba(0,0,0,0.3);border:2px solid #FFF;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
                       </div>`,
                iconSize: [34, 34],
                iconAnchor: [17, 17]
            });

            // Customer Active Order Pin Icon
            const customerIcon = L.divIcon({
                className: 'custom-customer-marker',
                html: `<div style="background:#3B7DDB;color:#FFF;border-radius:50%;width:30px;height:30px;display:flex;align-items:center;justify-content:center;box-shadow:0 3px 8px rgba(0,0,0,0.3);border:2px solid #FFF;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                       </div>`,
                iconSize: [30, 30],
                iconAnchor: [15, 15]
            });

            const bounds = L.latLngBounds();
            const activeStatuses = ['created', 'searching', 'accepted', 'on_the_way', 'arrived', 'in_progress'];
            const activeOrders = this.recentOrders.filter(ord => activeStatuses.includes(ord.status));
            const hasCoordinates = (lat, lng) => {
                const latitude = Number(lat);
                const longitude = Number(lng);
                return lat !== null && lat !== '' && lng !== null && lng !== ''
                    && Number.isFinite(latitude) && Number.isFinite(longitude)
                    && Math.abs(latitude) <= 90 && Math.abs(longitude) <= 180
                    && (latitude !== 0 || longitude !== 0);
            };
            const escapeHtml = value => String(value || '').replace(/[&<>"']/g, character => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            })[character]);
            const upsertMarker = (id, coordinates, icon, popup) => {
                const markerId = String(id);
                activeMarkerIds.add(markerId);
                let marker = this.mapMarkers.get(markerId);
                if (!marker) {
                    marker = L.marker(coordinates, { icon }).addTo(this.markersGroup);
                    marker.bindPopup(popup);
                    this.mapMarkers.set(markerId, marker);
                } else {
                    marker.setLatLng(coordinates);
                    marker.setIcon(icon);
                    marker.setPopupContent(popup);
                }
                bounds.extend(coordinates);
            };
            const plottedBarbers = new Set();

            this.onlineBarbers.forEach(b => {
                const lat = Number(b.lat);
                const lng = Number(b.lng);
                if (hasCoordinates(b.lat, b.lng)) {
                    upsertMarker(`barber-online-${b.id}`, [lat, lng], barberIcon, `
                        <div style="font-family:'Manrope',sans-serif;padding:4px;">
                            <strong style="font-size:14px;color:#1A1A1D;">${escapeHtml(b.name)}</strong>
                            <div style="font-size:12px;color:#2E9E5B;margin-top:2px;">● Online & Siap Tugas</div>
                        </div>
                    `);
                }
            });

            activeOrders.forEach(ord => {
                const barber = ord.barber;
                if (!barber || plottedBarbers.has(barber.id)
                    || !hasCoordinates(barber.last_lat, barber.last_lng)) return;

                const lat = Number(barber.last_lat);
                const lng = Number(barber.last_lng);
                plottedBarbers.add(barber.id);
                upsertMarker(`barber-${barber.id}`, [lat, lng], barberIcon, `
                    <div style="font-family:'Manrope',sans-serif;padding:4px;">
                        <strong style="font-size:14px;color:#1A1A1D;">${escapeHtml(barber.name || 'Pegawai Barber')}</strong>
                        <div style="font-size:12px;color:#6B6E76;margin-top:4px;">Barber aktif</div>
                    </div>
                `);
            });

            activeOrders.forEach(ord => {
                if (!hasCoordinates(ord.address_lat, ord.address_lng)) return;

                const lat = Number(ord.address_lat);
                const lng = Number(ord.address_lng);
                upsertMarker(`order-${ord.id}`, [lat, lng], customerIcon, `
                    <div style="font-family:'Manrope',sans-serif;padding:4px;">
                        <strong style="font-size:13px;color:#1A1A1D;">Pesanan #${String(ord.id).padStart(7, '0')}</strong>
                        <div style="font-size:12px;color:#6B6E76;">👤 ${escapeHtml(ord.customer?.name || 'Pelanggan')}</div>
                        <div style="font-size:12px;font-weight:600;color:#B8862E;margin-top:4px;">Rp ${Number(ord.total_price || 0).toLocaleString('id-ID')}</div>
                    </div>
                `);
            });

            this.mapMarkers.forEach((marker, id) => {
                if (!activeMarkerIds.has(id)) {
                    this.markersGroup.removeLayer(marker);
                    this.mapMarkers.delete(id);
                }
            });

            if (fitBounds && bounds.isValid()) {
                this.map.fitBounds(bounds, { padding: [30, 30], maxZoom: 14 });
            }
        },

        async fetchDashboard({ silent = false } = {}) {
            if (this.dashboardSyncInFlight) return;
            const token = localStorage.getItem('admin_token');
            if (!token) {
                if (!silent) window.location.href = '/admin/login';
                return;
            }
            this.dashboardSyncInFlight = true;
            try {
                const res = await fetch(`/api/v1/admin/orders/dashboard?_t=${Date.now()}`, {
                    headers: {
                        'Authorization': `Bearer ${token}`,
                        'Cache-Control': 'no-cache',
                        'Pragma': 'no-cache'
                    },
                    cache: 'no-store'
                });
                if (res.status === 401) {
                    if (!silent) window.location.href = '/admin/login';
                    return;
                }
                const data = await res.json();
                if (data.success) {
                    Object.assign(this.kpi, data.data.kpi);
                    Object.assign(this.statusSummary, data.data.status_summary);
                    this.barbersOnline = data.data.barbers_online;
                    this.onlineBarbers = data.data.online_barbers || [];
                    this.recentOrders.splice(
                        0,
                        this.recentOrders.length,
                        ...(data.data.recent_orders || [])
                    );
                    this.renderMapMarkers(!silent);
                }
            } catch (e) {
                if (silent) {
                    console.debug('Silent dashboard sync failed:', e);
                } else {
                    console.error('Dashboard API error:', e);
                }
            } finally {
                this.dashboardSyncInFlight = false;
            }
        },

        listenEcho() {
            if (window.Echo) {
                window.Echo.private('admin.dashboard')
                    .listen('OrderCreated', () => {
                        this.fetchDashboard({ silent: true });
                    })
                    .listen('OrderStatusUpdated', () => {
                        this.fetchDashboard({ silent: true });
                    })
                    .listen('BarberAvailabilityUpdated', () => {
                        this.fetchDashboard({ silent: true });
                    });
            }
        },

        toggleFullscreen() {
            const elem = document.getElementById('mapWrapper');
            if (!document.fullscreenElement) {
                elem.requestFullscreen().catch(err => {
                    console.error(`Error attempting to enable fullscreen: ${err.message}`);
                });
            } else {
                document.exitFullscreen();
            }
        },

        formatMoney(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        },

        formatDate(dateStr) {
            if (!dateStr) return '-';
            const date = new Date(dateStr);
            if (Number.isNaN(date.getTime())) return '-';
            return date.toLocaleString('id-ID', {
                timeZone: 'Asia/Jakarta',
                day: '2-digit',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23'
            }) + ' WIB';
        },

        getStatusBadge(status) {
            const map = {
                'searching': '<span class="badge badge-warning">Mencari</span>',
                'accepted': '<span class="badge badge-progress">Diterima</span>',
                'on_the_way': '<span class="badge badge-progress">Menuju</span>',
                'in_progress': '<span class="badge badge-progress">Cukur</span>',
                'completed': '<span class="badge badge-success">Selesai</span>',
                'canceled': '<span class="badge badge-danger">Batal</span>',
            };
            return map[status] || status;
        }
    }));
});
</script>
@endpush
