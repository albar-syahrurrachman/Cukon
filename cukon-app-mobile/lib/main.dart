import 'dart:async';

import 'package:app_links/app_links.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'app.dart';
import 'features/auth/presentation/auth_provider.dart';
import 'services/fcm_service.dart';

void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  try {
    await FcmService.instance.initialize();
  } catch (e) {
    debugPrint('FCM init in main failed: $e');
  }
  runApp(const ProviderScope(child: _SsoDeepLinkHandler(child: CukonApp())));
}

class _SsoDeepLinkHandler extends ConsumerStatefulWidget {
  const _SsoDeepLinkHandler({required this.child});

  final Widget child;

  @override
  ConsumerState<_SsoDeepLinkHandler> createState() =>
      _SsoDeepLinkHandlerState();
}

class _SsoDeepLinkHandlerState extends ConsumerState<_SsoDeepLinkHandler> {
  final AppLinks _appLinks = AppLinks();
  final Set<String> _handledSsoTickets = {};
  StreamSubscription<Uri>? _linkSubscription;
  bool _isProcessingSsoTicket = false;

  @override
  void initState() {
    super.initState();
    _linkSubscription = _appLinks.uriLinkStream.listen(
      _handleUri,
      onError: (Object error, StackTrace stackTrace) {
        debugPrint('SSO deep link stream failed: $error');
        debugPrintStack(stackTrace: stackTrace);
      },
    );
    unawaited(_handleInitialUri());
  }

  Future<void> _handleInitialUri() async {
    try {
      final initialUri = await _appLinks.getInitialLink();
      if (initialUri != null) await _handleUri(initialUri);
    } catch (error, stackTrace) {
      debugPrint('Initial SSO deep link could not be read: $error');
      debugPrintStack(stackTrace: stackTrace);
    }
  }

  Future<void> _handleUri(Uri uri) async {
    if (uri.scheme != 'cukon' ||
        (uri.host != 'sso-login' && !uri.pathSegments.contains('sso-login'))) {
      return;
    }
    final ticket = uri.queryParameters['ticket'];
    if (ticket == null ||
        ticket.isEmpty ||
        _isProcessingSsoTicket ||
        !_handledSsoTickets.add(ticket)) {
      return;
    }

    _isProcessingSsoTicket = true;
    try {
      await ref.read(authProvider.notifier).loginViaSso(ticket);
    } finally {
      _isProcessingSsoTicket = false;
    }
  }

  @override
  void dispose() {
    _linkSubscription?.cancel();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
