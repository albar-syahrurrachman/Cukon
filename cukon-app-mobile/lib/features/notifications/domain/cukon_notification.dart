class NotificationItem {
  final int id;
  final String title;
  final String message;
  final String category;
  final String? actionUrl;
  final DateTime createdAt;
  final bool isRead;

  const NotificationItem({
    required this.id,
    required this.title,
    required this.message,
    required this.category,
    this.actionUrl,
    required this.createdAt,
    this.isRead = false,
  });

  factory NotificationItem.fromJson(Map<String, dynamic> json, {bool isRead = false}) {
    DateTime parsedDate;
    try {
      parsedDate = json['created_at'] != null
          ? DateTime.parse(json['created_at'].toString()).toLocal()
          : DateTime.now();
    } catch (_) {
      parsedDate = DateTime.now();
    }

    final bool readFromJson = json['is_read'] == true || json['is_read'] == 1 || json['is_read'] == '1';
    final bool resolvedIsRead = isRead || readFromJson;

    return NotificationItem(
      id: json['id'] is num ? (json['id'] as num).toInt() : int.tryParse(json['id']?.toString() ?? '0') ?? 0,
      title: json['title']?.toString() ?? 'Pemberitahuan CUKON',
      message: json['message']?.toString() ?? '',
      category: json['category']?.toString() ?? 'announcement',
      actionUrl: json['action_url']?.toString(),
      createdAt: parsedDate,
      isRead: resolvedIsRead,
    );
  }

  NotificationItem copyWith({bool? isRead}) {
    return NotificationItem(
      id: id,
      title: title,
      message: message,
      category: category,
      actionUrl: actionUrl,
      createdAt: createdAt,
      isRead: isRead ?? this.isRead,
    );
  }
}
