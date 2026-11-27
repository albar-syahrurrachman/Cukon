import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:lucide_icons_flutter/lucide_icons.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../../../core/constants/app_colors.dart';
import '../../../../shared/widgets/cukon_top_notification.dart';
import '../../../../services/fcm_service.dart';
import '../barber_dispatch_provider.dart';
import 'barber_order_history_screen.dart';

class BarberOrderDetailScreen extends ConsumerStatefulWidget {
  const BarberOrderDetailScreen({super.key, required this.order});

  final Map<String, dynamic> order;

  @override
  ConsumerState<BarberOrderDetailScreen> createState() =>
      _BarberOrderDetailScreenState();
}

class _BarberOrderDetailScreenState
    extends ConsumerState<BarberOrderDetailScreen> {
  late final Map<String, dynamic> _order;
  bool _isAccepting = false;
  bool _isRejecting = false;

  @override
  void initState() {
    super.initState();
    _order = Map<String, dynamic>.from(widget.order);
  }

  Map<String, dynamic> _asMap(dynamic value) {
    if (value is Map<String, dynamic>) return value;
    if (value is Map) return Map<String, dynamic>.from(value);
    return <String, dynamic>{};
  }

  List<Map<String, dynamic>> _items() {
    final items = _order['items'];
    if (items is! List) return [];
    return items.whereType<Map>().map(_asMap).toList();
  }

  num _number(dynamic value) {
    if (value is num) return value;
    return num.tryParse(value?.toString().replaceAll(',', '') ?? '') ?? 0;
  }

  String _currency(dynamic amount) {
    final digits = _number(amount).toInt().abs().toString();
    final result = StringBuffer('Rp ');
    for (var index = 0; index < digits.length; index++) {
      result.write(digits[index]);
      final remaining = digits.length - index - 1;
      if (remaining > 0 && remaining % 3 == 0) result.write('.');
    }
    return result.toString();
  }

  String _phone(dynamic value) {
    var phone = value?.toString().trim() ?? '';
    if (phone.startsWith('+62')) {
      phone = '0${phone.substring(3)}';
    } else if (phone.startsWith('62')) {
      phone = '0${phone.substring(2)}';
    }
    return phone;
  }

  String _dateTime(dynamic value) {
    final raw = value?.toString().trim() ?? '';
    final parsed = DateTime.tryParse(raw);
    if (parsed == null) return raw.isEmpty ? '-' : raw;
    final date = parsed.isUtc ? parsed.add(const Duration(hours: 7)) : parsed;
    const months = [
      'Jan',
      'Feb',
      'Mar',
      'Apr',
      'Mei',
      'Jun',
      'Jul',
      'Agu',
      'Sep',
      'Okt',
      'Nov',
      'Des',
    ];
    return '${date.day.toString().padLeft(2, '0')} '
        '${months[date.month - 1]} ${date.year} • '
        '${date.hour.toString().padLeft(2, '0')}:'
        '${date.minute.toString().padLeft(2, '0')} WIB';
  }

  String get _status => _order['status']?.toString().toLowerCase().trim() ?? '';

  String _statusLabel(String status) {
    return switch (status) {
      'completed' => 'Selesai',
      'canceled' || 'cancelled' => 'Dibatalkan',
      'in_progress' => 'Sedang Cukur',
      'accepted' => 'Diterima',
      'on_the_way' => 'Menuju Lokasi',
      'arrived' => 'Tiba di Lokasi',
      'searching' => 'Menunggu Diterima',
      _ => status.replaceAll('_', ' '),
    };
  }

  Color _statusColor(String status) {
    return switch (status) {
      'completed' => AppColors.statusSuccess,
      'canceled' || 'cancelled' => AppColors.statusDanger,
      'accepted' || 'on_the_way' || 'arrived' => AppColors.gold600,
      'searching' => AppColors.gold500,
      'in_progress' => AppColors.statusProgress,
      _ => AppColors.gray500,
    };
  }

  Future<void> _contactCustomer(String phone, {required bool whatsapp}) async {
    final digits = phone.replaceAll(RegExp(r'\D'), '');
    if (digits.isEmpty) {
      CukonNotification.showError(
        context,
        message: 'Nomor telepon pelanggan tidak tersedia.',
      );
      return;
    }

    final international = digits.startsWith('0')
        ? '62${digits.substring(1)}'
        : digits;
    final uri = whatsapp
        ? Uri.https('wa.me', '/$international')
        : Uri(scheme: 'tel', path: phone);
    try {
      final launched = await launchUrl(
        uri,
        mode: LaunchMode.externalApplication,
      );
      if (!launched && mounted) {
        CukonNotification.showError(
          context,
          message: whatsapp
              ? 'Tidak dapat membuka WhatsApp.'
              : 'Tidak dapat membuka aplikasi telepon.',
        );
      }
    } catch (error) {
      debugPrint('Gagal membuka kontak pelanggan: $error');
      if (mounted) {
        CukonNotification.showError(
          context,
          message: whatsapp
              ? 'Tidak dapat membuka WhatsApp.'
              : 'Tidak dapat membuka aplikasi telepon.',
        );
      }
    }
  }

  Future<void> _acceptOrder() async {
    final orderId = int.tryParse(_order['id']?.toString() ?? '') ?? 0;
    if (orderId <= 0 || _isAccepting) return;

    setState(() => _isAccepting = true);
    try {
      await ref.read(barberDispatchProvider.notifier).acceptOrder(orderId);
      final state = ref.read(barberDispatchProvider);
      if (state.activeOrderId == orderId && state.activeOrderData != null) {
        if (!mounted) return;
        Navigator.pushReplacementNamed(
          context,
          '/barber-active-order',
          arguments: state.activeOrderData,
        );
      } else if (mounted) {
        CukonNotification.showError(
          context,
          message: state.error ?? 'Pesanan belum dapat diterima.',
        );
      }
    } catch (error) {
      debugPrint('Gagal menerima pesanan $orderId: $error');
      if (mounted) {
        CukonNotification.showError(
          context,
          message:
              ref.read(barberDispatchProvider).error ??
              'Pesanan belum dapat diterima.',
        );
      }
    } finally {
      if (mounted) setState(() => _isAccepting = false);
    }
  }

  Future<void> _confirmRejectOrder() async {
    if (_isAccepting || _isRejecting) return;

    final confirmed = await showDialog<bool>(
      context: context,
      builder: (dialogContext) => AlertDialog(
        title: const Text('Tolak Pesanan Ini?'),
        content: const Text(
          'Apakah Anda yakin tidak dapat mengambil pesanan ini? Pesanan akan '
          'dikembalikan ke antrean admin agar dapat dialihkan ke barber lain.',
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, false),
            child: const Text('Batal'),
          ),
          TextButton(
            onPressed: () => Navigator.pop(dialogContext, true),
            child: const Text(
              'Ya, Tolak Pesanan',
              style: TextStyle(
                color: AppColors.statusDanger,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ],
      ),
    );

    if (confirmed == true && mounted) await _rejectOrder();
  }

  Future<void> _rejectOrder() async {
    final orderId = int.tryParse(_order['id']?.toString() ?? '') ?? 0;
    if (orderId <= 0 || _isAccepting || _isRejecting) return;

    setState(() => _isRejecting = true);
    try {
      final rejected = await ref
          .read(barberDispatchProvider.notifier)
          .rejectOrder(orderId);
      await FcmService.cancelOrderNotification(orderId);
      if (!mounted) return;

      if (!rejected) {
        CukonNotification.showError(
          context,
          message:
              ref.read(barberDispatchProvider).error ??
              'Gagal menolak pesanan. Silakan coba lagi.',
        );
        return;
      }

      ref.invalidate(barberOrderHistoryProvider);
      CukonNotification.showSuccess(
        context,
        message: 'Pesanan berhasil ditolak dan dikembalikan ke antrean admin.',
      );
      Navigator.pop(context);
    } catch (error, stackTrace) {
      debugPrint('Gagal menolak penugasan pesanan $orderId: $error');
      debugPrintStack(stackTrace: stackTrace);
      if (mounted) {
        CukonNotification.showError(
          context,
          message:
              ref.read(barberDispatchProvider).error ??
              'Gagal menolak pesanan. Silakan coba lagi.',
        );
      }
    } finally {
      if (mounted) setState(() => _isRejecting = false);
    }
  }

  Widget _section({
    required String title,
    required IconData icon,
    required Widget child,
  }) {
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.only(bottom: 14),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: AppColors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppColors.gray200),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Icon(icon, size: 18, color: AppColors.gold600),
              const SizedBox(width: 8),
              Text(
                title,
                style: const TextStyle(
                  color: AppColors.gray900,
                  fontSize: 15,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          child,
        ],
      ),
    );
  }

  Widget _amountRow(
    String label,
    dynamic amount, {
    bool emphasized = false,
    Color? color,
  }) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: TextStyle(
                color: AppColors.gray600,
                fontSize: emphasized ? 14 : 12,
                fontWeight: emphasized ? FontWeight.w700 : FontWeight.w500,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              _currency(amount),
              textAlign: TextAlign.right,
              style: TextStyle(
                color: color ?? AppColors.gray800,
                fontSize: emphasized ? 15 : 12,
                fontWeight: emphasized ? FontWeight.w800 : FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _statusDetails() {
    final status = _status;
    if (status == 'canceled' || status == 'cancelled') {
      final reason = (_order['cancel_reason'] ?? _order['cancellation_reason'])
          ?.toString()
          .trim();
      return _section(
        title: 'Informasi Pembatalan',
        icon: LucideIcons.circleAlert,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _amountTextRow(
              'Dibatalkan oleh',
              _order['canceled_by']?.toString() ?? '-',
            ),
            _amountTextRow(
              'Alasan pembatalan',
              reason?.isNotEmpty == true ? reason! : '-',
            ),
            _amountTextRow(
              'Waktu pembatalan',
              _dateTime(_order['canceled_at']),
            ),
          ],
        ),
      );
    }

    if (status == 'searching') {
      return Container(
        width: double.infinity,
        margin: const EdgeInsets.only(bottom: 14),
        padding: const EdgeInsets.all(16),
        decoration: BoxDecoration(
          color: AppColors.gold50,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppColors.gold200),
        ),
        child: Column(
          children: [
            const Text(
              'Pesanan ini ditugaskan kepada Anda dan menunggu konfirmasi.',
              textAlign: TextAlign.center,
              style: TextStyle(
                color: AppColors.gold700,
                fontSize: 13,
                fontWeight: FontWeight.w600,
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: OutlinedButton(
                    onPressed: _isAccepting || _isRejecting
                        ? null
                        : _confirmRejectOrder,
                    style: OutlinedButton.styleFrom(
                      foregroundColor: AppColors.statusDanger,
                      side: const BorderSide(color: AppColors.statusDanger),
                      padding: const EdgeInsets.symmetric(vertical: 13),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                    child: _isRejecting
                        ? const SizedBox(
                            width: 18,
                            height: 18,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: AppColors.statusDanger,
                            ),
                          )
                        : const Text('Tolak'),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _isAccepting || _isRejecting
                        ? null
                        : _acceptOrder,
                    icon: _isAccepting
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: AppColors.white,
                            ),
                          )
                        : const Icon(LucideIcons.check, size: 17),
                    label: Text(_isAccepting ? 'Memproses...' : 'Terima'),
                    style: ElevatedButton.styleFrom(
                      backgroundColor: AppColors.gold500,
                      foregroundColor: AppColors.white,
                      padding: const EdgeInsets.symmetric(vertical: 13),
                      shape: RoundedRectangleBorder(
                        borderRadius: BorderRadius.circular(12),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ],
        ),
      );
    }

    if (const {'accepted', 'on_the_way', 'arrived', 'in_progress'}.contains(status)) {
      return Padding(
        padding: const EdgeInsets.only(bottom: 14),
        child: SizedBox(
          width: double.infinity,
          child: ElevatedButton.icon(
            onPressed: () {
              Navigator.pushNamed(
                context,
                '/barber-active-order',
                arguments: _order,
              );
            },
            icon: const Icon(LucideIcons.play, size: 17),
            label: const Text('Lanjutkan Eksekusi Pesanan'),
            style: ElevatedButton.styleFrom(
              backgroundColor: AppColors.gold500,
              foregroundColor: AppColors.white,
              padding: const EdgeInsets.symmetric(vertical: 13),
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(12),
              ),
            ),
          ),
        ),
      );
    }

    final review = _asMap(_order['review']);
    if (status == 'completed' && review.isNotEmpty) {
      final rating = int.tryParse(review['rating']?.toString() ?? '') ?? 0;
      return _section(
        title: 'Ulasan Pelanggan',
        icon: LucideIcons.star,
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: List.generate(
                5,
                (index) => Icon(
                  Icons.star,
                  size: 20,
                  color: index < rating ? AppColors.gold500 : AppColors.gray300,
                ),
              ),
            ),
            const SizedBox(height: 8),
            Text(
              review['comment']?.toString().trim().isNotEmpty == true
                  ? review['comment'].toString()
                  : 'Pelanggan tidak menambahkan komentar.',
              style: const TextStyle(
                color: AppColors.gray700,
                fontSize: 13,
                height: 1.4,
              ),
            ),
          ],
        ),
      );
    }
    return const SizedBox.shrink();
  }

  Widget _amountTextRow(String label, String value) {
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 5),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Text(
              label,
              style: const TextStyle(
                color: AppColors.gray600,
                fontSize: 12,
                fontWeight: FontWeight.w500,
              ),
            ),
          ),
          const SizedBox(width: 12),
          Flexible(
            child: Text(
              value,
              textAlign: TextAlign.right,
              style: const TextStyle(
                color: AppColors.gray800,
                fontSize: 12,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final orderId = (_order['id'] ?? _order['order_id'] ?? '').toString();
    final formattedId = orderId.padLeft(7, '0');
    final status = _status;
    final statusColor = _statusColor(status);
    final customer = _asMap(_order['customer']);
    final customerName = customer['name']?.toString().trim().isNotEmpty == true
        ? customer['name'].toString().trim()
        : 'Pelanggan';
    final customerInitial = customerName.substring(0, 1).toUpperCase();
    final rawCustomerPhoto = (customer['photo_url'] ??
            customer['photo'] ??
            customer['avatar'] ??
            customer['avatar_url'] ??
            customer['profile_photo_url'])
        ?.toString()
        .trim();
    final customerPhoto = (rawCustomerPhoto == null ||
            rawCustomerPhoto.isEmpty ||
            rawCustomerPhoto == 'null')
        ? null
        : rawCustomerPhoto;
    final phone = _phone(customer['phone']);
    final items = _items();
    final serviceSubtotal =
        _order['service_price_subtotal'] ??
        items.fold<num>(
          0,
          (total, item) => total + _number(item['price_at_order']),
        );

    return Scaffold(
      backgroundColor: AppColors.gray50,
      appBar: AppBar(
        backgroundColor: AppColors.gold500,
        foregroundColor: AppColors.white,
        elevation: 0,
        leading: IconButton(
          tooltip: 'Kembali',
          onPressed: () => Navigator.pop(context),
          icon: const Icon(LucideIcons.arrowLeft, size: 21),
        ),
        title: Text(
          'Detail Pesanan #$formattedId',
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(
            fontSize: 17,
            fontWeight: FontWeight.w700,
            color: AppColors.white,
          ),
        ),
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            _section(
              title: 'Status Pesanan',
              icon: LucideIcons.clipboardCheck,
              child: Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 12,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: statusColor.withOpacity(0.12),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      _statusLabel(status),
                      style: TextStyle(
                        color: statusColor,
                        fontSize: 12,
                        fontWeight: FontWeight.w700,
                      ),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      _dateTime(_order['created_at']),
                      textAlign: TextAlign.right,
                      style: const TextStyle(
                        color: AppColors.gray500,
                        fontSize: 11,
                      ),
                    ),
                  ),
                ],
              ),
            ),
            _section(
              title: 'Identitas Pelanggan',
              icon: LucideIcons.userRound,
              child: Column(
                children: [
                  Row(
                    children: [
                      ClipOval(
                        child: Container(
                          width: 50,
                          height: 50,
                          decoration: BoxDecoration(
                            color: AppColors.gold100,
                            shape: BoxShape.circle,
                            border: Border.all(
                              color: AppColors.gold300,
                              width: 1.0,
                            ),
                          ),
                          alignment: Alignment.center,
                          child: (customerPhoto != null && customerPhoto.isNotEmpty)
                              ? CachedNetworkImage(
                                  imageUrl: customerPhoto,
                                  width: 50,
                                  height: 50,
                                  fit: BoxFit.cover,
                                  placeholder: (_, _) => Center(
                                    child: Text(
                                      customerInitial,
                                      style: const TextStyle(
                                        color: AppColors.gold700,
                                        fontSize: 17,
                                        fontWeight: FontWeight.w800,
                                      ),
                                    ),
                                  ),
                                  errorWidget: (_, _, _) => Center(
                                    child: Text(
                                      customerInitial,
                                      style: const TextStyle(
                                        color: AppColors.gold700,
                                        fontSize: 17,
                                        fontWeight: FontWeight.w800,
                                      ),
                                    ),
                                  ),
                                )
                              : Text(
                                  customerInitial,
                                  style: const TextStyle(
                                    color: AppColors.gold700,
                                    fontSize: 17,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              customerName,
                              style: const TextStyle(
                                color: AppColors.gray900,
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              phone.isEmpty ? 'Nomor tidak tersedia' : phone,
                              style: const TextStyle(
                                color: AppColors.gray500,
                                fontSize: 12,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Row(
                    children: [
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: phone.isEmpty
                              ? null
                              : () => _contactCustomer(phone, whatsapp: true),
                          icon: const Icon(LucideIcons.messageCircle, size: 17),
                          label: const Text('WhatsApp'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: AppColors.statusSuccess,
                            side: const BorderSide(
                              color: AppColors.statusSuccess,
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: OutlinedButton.icon(
                          onPressed: phone.isEmpty
                              ? null
                              : () => _contactCustomer(phone, whatsapp: false),
                          icon: const Icon(LucideIcons.phone, size: 17),
                          label: const Text('Telepon'),
                          style: OutlinedButton.styleFrom(
                            foregroundColor: AppColors.gold700,
                            side: const BorderSide(color: AppColors.gold300),
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            _section(
              title: 'Layanan & Alamat',
              icon: LucideIcons.scissors,
              child: Column(
                children: [
                  if (items.isEmpty)
                    _amountTextRow('Layanan', 'Layanan Cukur Cukon')
                  else
                    ...items.map(
                      (item) => Padding(
                        padding: const EdgeInsets.only(bottom: 10),
                        child: _amountTextRow(
                          item['service_name']?.toString() ?? 'Layanan Cukur',
                          _currency(item['price_at_order']),
                        ),
                      ),
                    ),
                  const Divider(height: 18, color: AppColors.gray200),
                  Row(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Icon(
                        LucideIcons.mapPin,
                        size: 18,
                        color: AppColors.gold600,
                      ),
                      const SizedBox(width: 9),
                      Expanded(
                        child: Text(
                          _order['address_detail']
                                      ?.toString()
                                      .trim()
                                      .isNotEmpty ==
                                  true
                              ? _order['address_detail'].toString()
                              : 'Alamat tidak tersedia',
                          style: const TextStyle(
                            color: AppColors.gray700,
                            fontSize: 13,
                            height: 1.4,
                          ),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            _section(
              title: 'Rincian Pembayaran',
              icon: LucideIcons.wallet,
              child: Column(
                children: [
                  _amountRow('Subtotal Jasa', serviceSubtotal),
                  _amountRow('Ongkos Perjalanan', _order['travel_fee']),
                  const Padding(
                    padding: EdgeInsets.symmetric(vertical: 8),
                    child: Divider(height: 1, color: AppColors.gray300),
                  ),
                  _amountRow(
                    'Total Kas Tunai Diterima',
                    _order['total_price'],
                    emphasized: true,
                    color: AppColors.statusSuccess,
                  ),
                  _amountTextRow(
                    'Metode Pembayaran',
                    _order['payment_method']?.toString() == 'cash'
                        ? 'Tunai (Cash)'
                        : _order['payment_method']?.toString().isNotEmpty ==
                              true
                        ? _order['payment_method'].toString()
                        : 'Tunai (Cash)',
                  ),
                ],
              ),
            ),
            _statusDetails(),
          ],
        ),
      ),
    );
  }
}
