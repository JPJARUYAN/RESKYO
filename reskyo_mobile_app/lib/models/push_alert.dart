class PushAlert {
  final String title;
  final String body;
  final Map<String, String> data;
  final DateTime receivedAt;

  PushAlert({
    required this.title,
    required this.body,
    this.data = const {},
    DateTime? receivedAt,
  }) : receivedAt = receivedAt ?? DateTime.now();
}
