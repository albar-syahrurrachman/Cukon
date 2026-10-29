import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../core/utils/app_version_helper.dart';
import '../../../../core/utils/responsive_helper.dart';

class SplashScreen extends StatefulWidget {
  const SplashScreen({super.key});

  @override
  State<SplashScreen> createState() => _SplashScreenState();
}

class _SplashScreenState extends State<SplashScreen>
    with SingleTickerProviderStateMixin {
  late final AnimationController _animationController;
  late final Animation<double> _logoOpacity;
  late final Animation<double> _logoScale;
  late final Animation<double> _brandOpacity;
  late final Animation<Offset> _brandSlide;
  late final Animation<double> _taglineOpacity;
  late final Animation<Offset> _taglineSlide;
  late final Animation<double> _footerOpacity;

  @override
  void initState() {
    super.initState();
    _animationController = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1200),
    )..forward();

    _logoOpacity = _animationController.drive(
      CurveTween(curve: const Interval(0, 0.55, curve: Curves.easeOutCubic)),
    );
    _logoScale = Tween<double>(begin: 0.82, end: 1).animate(
      CurvedAnimation(
        parent: _animationController,
        curve: const Interval(0, 0.58, curve: Curves.easeOutCubic),
      ),
    );
    _brandOpacity = _animationController.drive(
      CurveTween(curve: const Interval(0.2, 0.7, curve: Curves.easeOutCubic)),
    );
    _brandSlide = Tween<Offset>(begin: const Offset(0, 0.28), end: Offset.zero)
        .animate(
          CurvedAnimation(
            parent: _animationController,
            curve: const Interval(0.2, 0.7, curve: Curves.easeOutCubic),
          ),
        );
    _taglineOpacity = _animationController.drive(
      CurveTween(curve: const Interval(0.45, 0.84, curve: Curves.easeOutCubic)),
    );
    _taglineSlide = Tween<Offset>(begin: const Offset(0, 0.2), end: Offset.zero)
        .animate(
          CurvedAnimation(
            parent: _animationController,
            curve: const Interval(0.45, 0.84, curve: Curves.easeOutCubic),
          ),
        );
    _footerOpacity = _animationController.drive(
      CurveTween(curve: const Interval(0.75, 1, curve: Curves.easeOut)),
    );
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
          Image.asset('assets/images/barbershop.png', fit: BoxFit.cover),
          const DecoratedBox(
            decoration: BoxDecoration(
              gradient: LinearGradient(
                begin: Alignment.topCenter,
                end: Alignment.bottomCenter,
                colors: [
                  Color(0x55000000),
                  Colors.transparent,
                  Color(0x66000000),
                ],
                stops: [0, 0.45, 1],
              ),
            ),
          ),
          const DecoratedBox(
            decoration: BoxDecoration(
              gradient: RadialGradient(
                center: Alignment(0, -0.05),
                radius: 0.75,
                colors: [Color(0x66000000), Colors.transparent],
              ),
            ),
          ),
          const Positioned.fill(
            child: IgnorePointer(
              child: CustomPaint(painter: _CornerAccentPainter()),
            ),
          ),
          SafeArea(
            child: Center(
              child: Padding(
                padding: EdgeInsets.symmetric(
                  horizontal: ResponsiveHelper.wp(context, 8),
                ),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    FadeTransition(
                      opacity: _logoOpacity,
                      child: ScaleTransition(
                        scale: _logoScale,
                        child: Container(
                          width: iconSize,
                          height: iconSize,
                          decoration: const BoxDecoration(
                            boxShadow: [
                              BoxShadow(
                                color: Color(0x66000000),
                                blurRadius: 14,
                                offset: Offset(0, 5),
                              ),
                            ],
                          ),
                          child: Image.asset(
                            'assets/images/cukon.png',
                            fit: BoxFit.contain,
                          ),
                        ),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2.2)),
                    FadeTransition(
                      opacity: _brandOpacity,
                      child: SlideTransition(
                        position: _brandSlide,
                        child: Text.rich(
                          const TextSpan(
                            children: [
                              TextSpan(text: 'CUK'),
                              TextSpan(
                                text: 'ON',
                                style: TextStyle(color: AppColors.gold500),
                              ),
                            ],
                          ),
                          style: GoogleFonts.manrope(
                            color: AppColors.white,
                            fontSize: ResponsiveHelper.sp(context, 34),
                            fontWeight: FontWeight.w800,
                            height: 1,
                            letterSpacing: ResponsiveHelper.sp(context, 1.2),
                            shadows: const [
                              Shadow(
                                color: Colors.black54,
                                blurRadius: 8,
                                offset: Offset(0, 2),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 1.1)),
                    FadeTransition(
                      opacity: _taglineOpacity,
                      child: SlideTransition(
                        position: _taglineSlide,
                        child: Text(
                          'Cukur Profesional di Ujung Jari Anda',
                          textAlign: TextAlign.center,
                          style: GoogleFonts.manrope(
                            color: Colors.white,
                            fontSize: ResponsiveHelper.sp(context, 13.5),
                            fontWeight: FontWeight.w400,
                            height: 1.35,
                            shadows: const [
                              Shadow(
                                color: Colors.black54,
                                blurRadius: 8,
                                offset: Offset(0, 2),
                              ),
                            ],
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          Positioned(
            left: 0,
            right: 0,
            bottom: ResponsiveHelper.hp(context, 3.5),
            child: SafeArea(
              top: false,
              child: FadeTransition(
                opacity: _footerOpacity,
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const SizedBox(
                      width: 22,
                      height: 22,
                      child: CircularProgressIndicator(
                        strokeWidth: 2.2,
                        valueColor: AlwaysStoppedAnimation<Color>(
                          AppColors.gold500,
                        ),
                      ),
                    ),
                    SizedBox(height: ResponsiveHelper.hp(context, 2)),
                    Padding(
                      padding: EdgeInsets.symmetric(
                        horizontal: ResponsiveHelper.wp(context, 5),
                      ),
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Divider(
                                  color: AppColors.gold500.withValues(
                                    alpha: 0.7,
                                  ),
                                  height: 1,
                                  thickness: 1,
                                ),
                              ),
                              Padding(
                                padding: EdgeInsets.symmetric(
                                  horizontal: ResponsiveHelper.wp(context, 3),
                                ),
                                child: Icon(
                                  Icons.content_cut,
                                  color: AppColors.gold500,
                                  size: ResponsiveHelper.sp(context, 16),
                                ),
                              ),
                              Expanded(
                                child: Divider(
                                  color: AppColors.gold500.withValues(
                                    alpha: 0.7,
                                  ),
                                  height: 1,
                                  thickness: 1,
                                ),
                              ),
                            ],
                          ),
                          SizedBox(height: ResponsiveHelper.hp(context, 1.2)),
                          Text(
                            'CUKUR • RAPI • STYLISH',
                            textAlign: TextAlign.center,
                            style: GoogleFonts.manrope(
                              color: Colors.white.withValues(alpha: 0.85),
                              fontSize: ResponsiveHelper.sp(context, 10),
                              fontWeight: FontWeight.w600,
                              letterSpacing: ResponsiveHelper.sp(context, 1.4),
                            ),
                          ),
                          const SizedBox(height: 8),
                          Text(
                            '© ${DateTime.now().year} Cukon. All Rights Reserved.',
                            textAlign: TextAlign.center,
                            style: GoogleFonts.manrope(
                              color: Colors.white.withValues(alpha: 0.75),
                              fontSize: ResponsiveHelper.sp(context, 10),
                              letterSpacing: 0.8,
                            ),
                          ),
                          const SizedBox(height: 6),
                          FutureBuilder<String>(
                            future: AppVersionHelper.getVersion(),
                            builder: (context, snapshot) => Text(
                              snapshot.hasError
                                  ? 'Versi 1.0.0'
                                  : 'Versi ${snapshot.data ?? '1.0.0'}',
                              style: GoogleFonts.manrope(
                                color: AppColors.gold300.withValues(alpha: 0.9),
                                fontSize: 10,
                                fontWeight: FontWeight.w500,
                                letterSpacing: 0.6,
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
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
