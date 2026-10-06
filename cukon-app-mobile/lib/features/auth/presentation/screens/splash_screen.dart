import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';
import 'package:cukon_mobile/core/utils/responsive_helper.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _animationController;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 700),
    )..forward();
  }

  @override
  void dispose() {
    _animationController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final iconSize = ResponsiveHelper.wp(context, 28);

    return Scaffold(
      body: Stack(
        fit: StackFit.expand,
        children: [
          // ── Background photo ─────────────────────────────
          Image.asset('assets/images/splash_background.jpg', fit: BoxFit.cover),

          // ── Linear gradient overlay (top/bottom darken) ──
          // Tengah diperkuat dari alpha 0.18 -> 0.48 supaya foto
          // tidak terlalu "ramai" di sekitar logo & teks.
          DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  AppColors.charcoal950.withValues(alpha: 0.75),
                  AppColors.charcoal950.withValues(alpha: 0.48),
                  AppColors.charcoal950.withValues(alpha: 0.82),
                ],
              ),
            ),
          ),

          // ── Radial vignette focused behind the logo ──────
          // Membuat area sekitar logo jadi titik fokus yang lebih
          // gelap & tenang dibanding sisi lain foto.
          DecoratedBox(
            decoration: BoxDecoration(
              gradient: RadialGradient(
                center: const Alignment(0, -0.05),
                radius: 1.15,
                colors: [
                  AppColors.charcoal950.withValues(alpha: 0.55),
                  AppColors.charcoal950.withValues(alpha: 0.15),
                ],
              ),
            ),
          ),

          // ── Corner gold accent lines ──────────────────────
          const Positioned.fill(
            child: IgnorePointer(
              child: CustomPaint(painter: _CornerAccentPainter()),
            ),
          ),

          // ── Logo + brand text + tagline ───────────────────
          SafeArea(
            child: FadeTransition(
              opacity: CurvedAnimation(
                parent: _animationController,
                curve: Curves.easeOutCubic,
              ),
              child: ScaleTransition(
                scale: Tween<double>(begin: 0.86, end: 1.0).animate(
                  CurvedAnimation(
                    parent: _animationController,
                    curve: Curves.easeOutCubic,
                  ),
                ),
                child: Center(
                  child: Padding(
                    padding: EdgeInsets.symmetric(
                      horizontal: ResponsiveHelper.wp(context, 8),
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        SizedBox(
                          width: iconSize,
                          height: iconSize,
                          child: Image.asset(
                            'assets/images/cukon.png',
                            fit: BoxFit.contain,
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 2.2)),
                        Text.rich(
                          TextSpan(
                            children: [
                              const TextSpan(text: 'CUK'),
                              const TextSpan(
                                text: 'ON',
                                style: TextStyle(color: AppColors.gold500),
                              ),
                            ],
                          ),
                          style: GoogleFonts.manrope(
                            color: AppColors.white,
                            fontSize: ResponsiveHelper.sp(context, 34),
                            fontWeight: FontWeight.w800,
                            height: 1.0,
                            letterSpacing: ResponsiveHelper.sp(context, 1.2),
                          ),
                        ),
                        SizedBox(height: ResponsiveHelper.hp(context, 1.1)),
                        Text(
                          'Cukur Profesional di Ujung Jari Anda',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: AppColors.gray300,
                            fontSize: ResponsiveHelper.sp(context, 14),
                            fontWeight: FontWeight.w400,
                            height: 1.35,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),

          // ── Loading spinner ────────────────────────────────
          // Jarak dari bawah ditambah (8% -> 10% hp) supaya tidak
          // terasa berdesakan dengan objek foto (kursi barber) di
          // bagian bawah layar.
          Positioned(
            bottom: ResponsiveHelper.hp(context, 10),
            left: 0,
            right: 0,
            child: Center(
              child: SizedBox(
                height: ResponsiveHelper.wp(context, 5.5),
                width: ResponsiveHelper.wp(context, 5.5),
                child: const CircularProgressIndicator(
                  strokeWidth: 2,
                  valueColor: AlwaysStoppedAnimation<Color>(AppColors.gold500),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}

class _CornerAccentPainter extends CustomPainter {
  const _CornerAccentPainter();

  @override
  void paint(Canvas canvas, Size size) {
    final paint = Paint()
      ..color = AppColors.gold500.withValues(alpha: 0.9)
      ..style = PaintingStyle.stroke
      ..strokeWidth = 1.2
      ..strokeCap = StrokeCap.round;

    final topPath = Path()
      ..moveTo(-size.width * 0.12, size.height * 0.12)
      ..quadraticBezierTo(
        size.width * 0.08,
        size.height * 0.04,
        size.width * 0.25,
        -size.height * 0.04,
      );

    final bottomPath = Path()
      ..moveTo(size.width * 1.12, size.height * 0.88)
      ..quadraticBezierTo(
        size.width * 0.92,
        size.height * 0.96,
        size.width * 0.75,
        size.height * 1.04,
      );

    canvas.drawPath(topPath, paint);
    canvas.drawPath(bottomPath, paint);
  }

  @override
  bool shouldRepaint(covariant CustomPainter oldDelegate) => false;
}
