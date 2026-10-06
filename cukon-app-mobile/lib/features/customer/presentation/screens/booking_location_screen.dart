import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_button.dart';
import '../../../../shared/widgets/cukon_text_field.dart';

class BookingLocationScreen extends ConsumerStatefulWidget {
  const BookingLocationScreen({super.key});

  @override
  ConsumerState<BookingLocationScreen> createState() =>
      _BookingLocationScreenState();
}

class _BookingLocationScreenState extends ConsumerState<BookingLocationScreen>
    with TickerProviderStateMixin {
  final _addressController = TextEditingController();
  final _noteController = TextEditingController();
  final _formKey = GlobalKey<FormState>();

  static const _mockLat = -6.2088;
  static const _mockLng = 106.8456;

  bool _useCurrentLocation = true;

  late final AnimationController _entranceController;
  late final Animation<double> _fadeIn;
  late final Animation<Offset> _slideIn;

  // Mock nearby barber markers for map preview
  final List<Map<String, dynamic>> _nearbyBarbers = [
    {
      'name': 'Ahmad Barber',
      'distance': '0.3 km',
      'rating': '4.9',
      'eta': '5 mnt',
    },
    {
      'name': 'Rizky Stylist',
      'distance': '0.7 km',
      'rating': '4.8',
      'eta': '8 mnt',
    },
    {
      'name': 'Budi Pro',
      'distance': '1.2 km',
      'rating': '4.7',
      'eta': '12 mnt',
    },
  ];

  @override
  void initState() {
    super.initState();
    _entranceController = AnimationController(
      duration: const Duration(milliseconds: 400),
      vsync: this,
    );
    _fadeIn = CurvedAnimation(
      parent: _entranceController,
      curve: Curves.easeOut,
    );
    _slideIn = Tween<Offset>(begin: const Offset(0, 0.06), end: Offset.zero)
        .animate(
          CurvedAnimation(
            parent: _entranceController,
            curve: Curves.easeOutCubic,
          ),
        );
    _entranceController.forward();
  }

  @override
  void dispose() {
    _entranceController.dispose();
    _addressController.dispose();
    _noteController.dispose();
    super.dispose();
  }

  void _handleNext() {
    if (_useCurrentLocation || (_formKey.currentState?.validate() ?? false)) {
      Navigator.pushNamed(
        context,
        '/booking-summary',
        arguments: {
          'address': _useCurrentLocation
              ? 'Lokasi Saat Ini (GPS)'
              : _addressController.text.trim(),
          'lat': _mockLat,
          'lng': _mockLng,
          'note': _noteController.text.trim(),
        },
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppColors.gray50,
      body: SafeArea(
        child: FadeTransition(
          opacity: _fadeIn,
          child: SlideTransition(
            position: _slideIn,
            child: Column(
              children: [
                // ── Header ──────────────────────────────────────────────────
                Container(
                  padding: const EdgeInsets.fromLTRB(4, 8, 16, 16),
                  decoration: const BoxDecoration(
                    color: AppColors.white,
                    border: Border(
                      bottom: BorderSide(color: AppColors.gray200, width: 1),
                    ),
                  ),
                  child: Row(
                    children: [
                      IconButton(
                        icon: const Icon(
                          LucideIcons.arrowLeft,
                          color: AppColors.gray900,
                        ),
                        onPressed: () => Navigator.pop(context),
                      ),
                      const SizedBox(width: 4),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'Atur Lokasi Kunjungan',
                              style: TextStyle(
                                fontSize: 17,
                                fontWeight: FontWeight.w700,
                                color: AppColors.gray900,
                              ),
                            ),
                            SizedBox(height: 2),
                            Text(
                              'Barber akan datang ke lokasi Anda',
                              style: TextStyle(
                                fontSize: 12,
                                color: AppColors.gray500,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),

                // ── Body ────────────────────────────────────────────────────
                Expanded(
                  child: Form(
                    key: _formKey,
                    child: ListView(
                      padding: const EdgeInsets.all(16),
                      children: [
                        // ── Map Preview Card ─────────────────────────────────
                        Container(
                          height: 180,
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(16),
                            border: Border.all(color: AppColors.gray200),
                            gradient: const LinearGradient(
                              colors: [Color(0xFFE8F5E9), Color(0xFFE3F2FD)],
                              begin: Alignment.topLeft,
                              end: Alignment.bottomRight,
                            ),
                          ),
                          clipBehavior: Clip.antiAlias,
                          child: Stack(
                            children: [
                              // Decorative grid lines for map feel
                              CustomPaint(
                                size: const Size(double.infinity, 180),
                                painter: _MapGridPainter(),
                              ),
                              // Center location pin
                              Center(
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.all(10),
                                      decoration: BoxDecoration(
                                        color: AppColors.white,
                                        shape: BoxShape.circle,
                                        boxShadow: [
                                          BoxShadow(
                                            color: Colors.black.withValues(
                                              alpha: 0.15,
                                            ),
                                            blurRadius: 8,
                                            offset: const Offset(0, 3),
                                          ),
                                        ],
                                      ),
                                      child: const Icon(
                                        LucideIcons.mapPin,
                                        size: 24,
                                        color: AppColors.gold500,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 10,
                                        vertical: 4,
                                      ),
                                      decoration: BoxDecoration(
                                        color: AppColors.gold500,
                                        borderRadius: BorderRadius.circular(12),
                                      ),
                                      child: const Text(
                                        'Lokasi Anda',
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w600,
                                          color: AppColors.white,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                              // Barber markers (mock)
                              Positioned(
                                top: 40,
                                left: 50,
                                child: _BarberMapDot(
                                  name: 'Ahmad',
                                  rating: '4.9',
                                ),
                              ),
                              Positioned(
                                bottom: 50,
                                right: 70,
                                child: _BarberMapDot(
                                  name: 'Rizky',
                                  rating: '4.8',
                                ),
                              ),
                              // Map overlay badge
                              Positioned(
                                top: 10,
                                right: 10,
                                child: Container(
                                  padding: const EdgeInsets.symmetric(
                                    horizontal: 8,
                                    vertical: 4,
                                  ),
                                  decoration: BoxDecoration(
                                    color: AppColors.white.withValues(
                                      alpha: 0.9,
                                    ),
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: const Row(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Icon(
                                        LucideIcons.users,
                                        size: 12,
                                        color: AppColors.gold500,
                                      ),
                                      SizedBox(width: 4),
                                      Text(
                                        '3 Barber Terdekat',
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w600,
                                          color: AppColors.gray900,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ],
                          ),
                        ),
                        const SizedBox(height: 16),

                        // ── Nearby Barbers Horizontal Scroll ─────────────────
                        SizedBox(
                          height: 80,
                          child: ListView.separated(
                            scrollDirection: Axis.horizontal,
                            itemCount: _nearbyBarbers.length,
                            separatorBuilder: (_, _) =>
                                const SizedBox(width: 10),
                            itemBuilder: (context, index) {
                              final b = _nearbyBarbers[index];
                              return Container(
                                width: 150,
                                padding: const EdgeInsets.all(10),
                                decoration: BoxDecoration(
                                  color: AppColors.white,
                                  borderRadius: BorderRadius.circular(12),
                                  border: Border.all(
                                    color: AppColors.gray200,
                                    width: 1,
                                  ),
                                ),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Row(
                                      children: [
                                        Container(
                                          padding: const EdgeInsets.all(4),
                                          decoration: BoxDecoration(
                                            color: AppColors.gold50,
                                            borderRadius: BorderRadius.circular(
                                              6,
                                            ),
                                          ),
                                          child: const Icon(
                                            LucideIcons.scissors,
                                            size: 12,
                                            color: AppColors.gold500,
                                          ),
                                        ),
                                        const SizedBox(width: 6),
                                        Expanded(
                                          child: Text(
                                            b['name'] as String,
                                            style: const TextStyle(
                                              fontSize: 12,
                                              fontWeight: FontWeight.w600,
                                              color: AppColors.gray900,
                                            ),
                                            overflow: TextOverflow.ellipsis,
                                          ),
                                        ),
                                      ],
                                    ),
                                    const SizedBox(height: 6),
                                    Row(
                                      children: [
                                        const Icon(
                                          LucideIcons.star,
                                          size: 10,
                                          color: AppColors.gold500,
                                        ),
                                        const SizedBox(width: 2),
                                        Text(
                                          b['rating'] as String,
                                          style: const TextStyle(
                                            fontSize: 10,
                                            fontWeight: FontWeight.w600,
                                            color: AppColors.gray900,
                                          ),
                                        ),
                                        const SizedBox(width: 8),
                                        const Icon(
                                          LucideIcons.clock,
                                          size: 10,
                                          color: AppColors.gray400,
                                        ),
                                        const SizedBox(width: 2),
                                        Text(
                                          b['eta'] as String,
                                          style: const TextStyle(
                                            fontSize: 10,
                                            color: AppColors.gray500,
                                          ),
                                        ),
                                      ],
                                    ),
                                  ],
                                ),
                              );
                            },
                          ),
                        ),
                        const SizedBox(height: 20),

                        // ── Location Options ──────────────────────────────────
                        const Text(
                          'Pilih Metode Lokasi',
                          style: TextStyle(
                            fontSize: 14,
                            fontWeight: FontWeight.w600,
                            color: AppColors.gray900,
                          ),
                        ),
                        const SizedBox(height: 10),

                        // GPS Option
                        GestureDetector(
                          onTap: () =>
                              setState(() => _useCurrentLocation = true),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 200),
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: _useCurrentLocation
                                  ? AppColors.gold50
                                  : AppColors.white,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(
                                color: _useCurrentLocation
                                    ? AppColors.gold500
                                    : AppColors.gray200,
                                width: _useCurrentLocation ? 1.5 : 1,
                              ),
                            ),
                            child: Row(
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(8),
                                  decoration: BoxDecoration(
                                    color: _useCurrentLocation
                                        ? AppColors.gold500
                                        : AppColors.gray100,
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Icon(
                                    LucideIcons.navigation,
                                    size: 16,
                                    color: _useCurrentLocation
                                        ? AppColors.white
                                        : AppColors.gray500,
                                  ),
                                ),
                                const SizedBox(width: 12),
                                Expanded(
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      const Text(
                                        'Gunakan Lokasi GPS',
                                        style: TextStyle(
                                          fontSize: 13,
                                          fontWeight: FontWeight.w600,
                                          color: AppColors.gray900,
                                        ),
                                      ),
                                      Text(
                                        'Lat: ${_mockLat.toStringAsFixed(4)}, Lng: ${_mockLng.toStringAsFixed(4)}',
                                        style: const TextStyle(
                                          fontSize: 11,
                                          color: AppColors.gray500,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                                AnimatedContainer(
                                  duration: const Duration(milliseconds: 200),
                                  width: 18,
                                  height: 18,
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    color: _useCurrentLocation
                                        ? AppColors.gold500
                                        : AppColors.white,
                                    border: Border.all(
                                      color: _useCurrentLocation
                                          ? AppColors.gold500
                                          : AppColors.gray300,
                                      width: 2,
                                    ),
                                  ),
                                  child: _useCurrentLocation
                                      ? const Icon(
                                          Icons.check,
                                          size: 12,
                                          color: AppColors.white,
                                        )
                                      : null,
                                ),
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 10),

                        // Manual Address Option
                        GestureDetector(
                          onTap: () =>
                              setState(() => _useCurrentLocation = false),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 200),
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              color: !_useCurrentLocation
                                  ? AppColors.gold50
                                  : AppColors.white,
                              borderRadius: BorderRadius.circular(12),
                              border: Border.all(
                                color: !_useCurrentLocation
                                    ? AppColors.gold500
                                    : AppColors.gray200,
                                width: !_useCurrentLocation ? 1.5 : 1,
                              ),
                            ),
                            child: Row(
                              children: [
                                Container(
                                  padding: const EdgeInsets.all(8),
                                  decoration: BoxDecoration(
                                    color: !_useCurrentLocation
                                        ? AppColors.gold500
                                        : AppColors.gray100,
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Icon(
                                    LucideIcons.pencil,
                                    size: 16,
                                    color: !_useCurrentLocation
                                        ? AppColors.white
                                        : AppColors.gray500,
                                  ),
                                ),
                                const SizedBox(width: 12),
                                const Expanded(
                                  child: Text(
                                    'Ketik Alamat Manual',
                                    style: TextStyle(
                                      fontSize: 13,
                                      fontWeight: FontWeight.w600,
                                      color: AppColors.gray900,
                                    ),
                                  ),
                                ),
                                AnimatedContainer(
                                  duration: const Duration(milliseconds: 200),
                                  width: 18,
                                  height: 18,
                                  decoration: BoxDecoration(
                                    shape: BoxShape.circle,
                                    color: !_useCurrentLocation
                                        ? AppColors.gold500
                                        : AppColors.white,
                                    border: Border.all(
                                      color: !_useCurrentLocation
                                          ? AppColors.gold500
                                          : AppColors.gray300,
                                      width: 2,
                                    ),
                                  ),
                                  child: !_useCurrentLocation
                                      ? const Icon(
                                          Icons.check,
                                          size: 12,
                                          color: AppColors.white,
                                        )
                                      : null,
                                ),
                              ],
                            ),
                          ),
                        ),

                        // Manual address input (animated show/hide)
                        AnimatedSize(
                          duration: const Duration(milliseconds: 250),
                          curve: Curves.easeInOut,
                          child: !_useCurrentLocation
                              ? Padding(
                                  padding: const EdgeInsets.only(top: 12),
                                  child: CukonTextField(
                                    controller: _addressController,
                                    hintText:
                                        'Contoh: Jl. Kebon Jeruk No. 12, Jakarta Barat',
                                    maxLines: 3,
                                    validator: (value) {
                                      if (!_useCurrentLocation &&
                                          (value == null ||
                                              value.trim().isEmpty)) {
                                        return 'Alamat wajib diisi';
                                      }
                                      return null;
                                    },
                                  ),
                                )
                              : const SizedBox.shrink(),
                        ),

                        const SizedBox(height: 16),

                        // Optional note field
                        const Text(
                          'Catatan untuk Barber (Opsional)',
                          style: TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w600,
                            color: AppColors.gray900,
                          ),
                        ),
                        const SizedBox(height: 8),
                        CukonTextField(
                          controller: _noteController,
                          hintText:
                              'Contoh: Pagar hitam, masuk gang ke kiri...',
                          maxLines: 2,
                        ),

                        const SizedBox(height: 28),
                      ],
                    ),
                  ),
                ),

                // ── Bottom CTA ───────────────────────────────────────────────
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 12,
                  ),
                  decoration: const BoxDecoration(
                    color: AppColors.white,
                    border: Border(
                      top: BorderSide(color: AppColors.gray200, width: 1),
                    ),
                  ),
                  child: CukonButton(
                    label: 'Konfirmasi Lokasi & Lanjut',
                    icon: LucideIcons.arrowRight,
                    onPressed: _handleNext,
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}

/// Decorative map grid background painter
class _MapGridPainter extends CustomPainter {
  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = Colors.green.withValues(alpha: 0.08)
      ..strokeWidth = 1;

    const spacing = 32.0;

    for (double x = 0; x < size.width; x += spacing) {
      canvas.drawLine(Offset(x, 0), Offset(x, size.height), paint);
    }
    for (double y = 0; y < size.height; y += spacing) {
      canvas.drawLine(Offset(0, y), Offset(size.width, y), paint);
    }

    // Draw a couple of "road" lines
    final roadPaint = Paint()
      ..color = Colors.white.withValues(alpha: 0.6)
      ..strokeWidth = 6
      ..strokeCap = StrokeCap.round;

    canvas.drawLine(
      Offset(0, size.height * 0.6),
      Offset(size.width, size.height * 0.6),
      roadPaint,
    );
    canvas.drawLine(
      Offset(size.width * 0.3, 0),
      Offset(size.width * 0.3, size.height),
      roadPaint,
    );
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}

/// Small barber marker pin on the map preview
class _BarberMapDot extends StatelessWidget {
  final String name;
  final String rating;

  const _BarberMapDot({required this.name, required this.rating});

  @override
  Widget build(BuildContext context) {
    return Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
          decoration: BoxDecoration(
            color: AppColors.gray900,
            borderRadius: BorderRadius.circular(8),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.15),
                blurRadius: 4,
                offset: const Offset(0, 2),
              ),
            ],
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              const Icon(
                LucideIcons.scissors,
                size: 8,
                color: AppColors.gold500,
              ),
              const SizedBox(width: 3),
              Text(
                name,
                style: const TextStyle(
                  fontSize: 9,
                  fontWeight: FontWeight.w700,
                  color: AppColors.white,
                ),
              ),
            ],
          ),
        ),
        Container(
          width: 6,
          height: 6,
          decoration: const BoxDecoration(
            color: AppColors.gold500,
            shape: BoxShape.circle,
          ),
        ),
      ],
    );
  }
}
