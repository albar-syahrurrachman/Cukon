import 'dart:async';

import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';

import '../../core/constants/app_colors.dart';

enum _NotificationType { success, error, info }

class CukonNotification {
  CukonNotification._();

  static OverlayEntry? _currentEntry;

  static void showSuccess(
    BuildContext context, {
    required String message,
    String? title,
  }) {
    _show(context, type: _NotificationType.success, message: message);
  }

  static void showError(
    BuildContext context, {
    required String? message,
    String? title,
  }) {
    _show(
      context,
      type: _NotificationType.error,
      message: _sanitizeErrorMessage(message),
    );
  }

  static void showInfo(
    BuildContext context, {
    required String message,
    String? title,
  }) {
    _show(context, type: _NotificationType.info, message: message);
  }

  static String _sanitizeErrorMessage(String? message) {
    final trimmedMessage = message?.trim() ?? '';
    if (trimmedMessage.isEmpty) {
      return 'Terjadi kendala. Silakan coba beberapa saat lagi.';
    }

    final normalizedMessage = trimmedMessage.toLowerCase();
    final isConnectionError = RegExp(
      r'dioexception\s*\[connection|socketexception|failed host lookup|'
      r'network|connection (?:error|failed|timed out|refused|reset)|'
      r'timed out|timeout|no internet|internet connection',
    ).hasMatch(normalizedMessage);
    if (isConnectionError) {
      return 'Koneksi internet terputus. Silakan periksa jaringan Anda.';
    }

    if (RegExp(r'\b500\b|\bnull\b').hasMatch(normalizedMessage)) {
      return 'Terjadi kendala. Silakan coba beberapa saat lagi.';
    }

    final cleanMessage = trimmedMessage
        .replaceFirst(
          RegExp(r'^(?:\w*Exception):\s*', caseSensitive: false),
          '',
        )
        .trim();
    if (cleanMessage.isEmpty ||
        RegExp(
          r'\b(?:dioexception|socketexception|failed host lookup)\b',
        ).hasMatch(cleanMessage.toLowerCase())) {
      return 'Terjadi kendala. Silakan coba beberapa saat lagi.';
    }
    return cleanMessage;
  }

  static void _show(
    BuildContext context, {
    required _NotificationType type,
    required String message,
  }) {
    final overlay = Overlay.of(context, rootOverlay: true);
    _currentEntry?.remove();
    _currentEntry = null;
    late final OverlayEntry entry;

    void removeEntry() {
      if (!identical(_currentEntry, entry)) return;
      _currentEntry = null;
      entry.remove();
    }

    entry = OverlayEntry(
      builder: (_) => _CukonTopNotification(
        type: type,
        message: message,
        onDismiss: removeEntry,
      ),
    );
    _currentEntry = entry;
    overlay.insert(entry);
  }
}

class _CukonTopNotification extends StatefulWidget {
  const _CukonTopNotification({
    required this.type,
    required this.message,
    required this.onDismiss,
  });

  final _NotificationType type;
  final String message;
  final VoidCallback onDismiss;

  @override
  State<_CukonTopNotification> createState() => _CukonTopNotificationState();
}

class _CukonTopNotificationState extends State<_CukonTopNotification>
    with SingleTickerProviderStateMixin {
  late final AnimationController _controller;
  late final Animation<Offset> _slideAnimation;
  late final Animation<double> _fadeAnimation;
  late final Timer _dismissTimer;

  Color get _backgroundColor => switch (widget.type) {
    _NotificationType.success => const Color(0xFF43A047),
    _NotificationType.error => const Color(0xFFE53935),
    _NotificationType.info => AppColors.charcoal950,
  };

  IconData get _icon => switch (widget.type) {
    _NotificationType.success => Icons.check_circle_outline,
    _NotificationType.error => Icons.error_outline,
    _NotificationType.info => LucideIcons.crown,
  };

  Color get _iconColor =>
      widget.type == _NotificationType.info ? AppColors.gold500 : Colors.white;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 280),
      reverseDuration: const Duration(milliseconds: 180),
    );
    final curvedAnimation = CurvedAnimation(
      parent: _controller,
      curve: Curves.easeOutCubic,
      reverseCurve: Curves.easeInCubic,
    );
    _slideAnimation = Tween<Offset>(
      begin: const Offset(0, -1),
      end: Offset.zero,
    ).animate(curvedAnimation);
    _fadeAnimation = curvedAnimation;
    _controller.forward();
    _dismissTimer = Timer(const Duration(milliseconds: 3500), _dismiss);
  }

  void _dismiss() {
    if (!mounted) return;
    _controller.reverse().whenComplete(() {
      if (mounted) widget.onDismiss();
    });
  }

  void _dismissImmediately() {
    _dismissTimer.cancel();
    widget.onDismiss();
  }

  @override
  void dispose() {
    _dismissTimer.cancel();
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Positioned(
      top: 0,
      left: 0,
      right: 0,
      child: SafeArea(
        top: true,
        bottom: false,
        child: Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          child: SlideTransition(
            position: _slideAnimation,
            child: FadeTransition(
              opacity: _fadeAnimation,
              child: Dismissible(
                key: const ValueKey('cukon-top-notification'),
                direction: DismissDirection.up,
                onDismissed: (_) => _dismissImmediately(),
                child: Material(
                  color: Colors.transparent,
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 11,
                    ),
                    decoration: BoxDecoration(
                      color: _backgroundColor,
                      borderRadius: BorderRadius.circular(10),
                      border: widget.type == _NotificationType.info
                          ? Border.all(
                              color: AppColors.gold500.withValues(alpha: 0.35),
                              width: 1,
                            )
                          : null,
                      boxShadow: const [
                        BoxShadow(
                          color: Colors.black26,
                          blurRadius: 8,
                          offset: Offset(0, 3),
                        ),
                      ],
                    ),
                    child: Row(
                      crossAxisAlignment: CrossAxisAlignment.center,
                      children: [
                        Icon(_icon, color: _iconColor, size: 18),
                        const SizedBox(width: 12),
                        Expanded(
                          child: Text(
                            widget.message,
                            style: GoogleFonts.manrope(
                              color: Colors.white,
                              fontWeight: FontWeight.w600,
                              fontSize: 13,
                            ),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
