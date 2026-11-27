class NarrativeReport {
  final int id;
  final int dispatchId;
  final int userId;
  final String originalFilename;
  final String? mimeType;
  final int? fileSize;
  final String? userName;
  final DateTime? createdAt;

  NarrativeReport({
    required this.id,
    required this.dispatchId,
    required this.userId,
    required this.originalFilename,
    this.mimeType,
    this.fileSize,
    this.userName,
    this.createdAt,
  });

  factory NarrativeReport.fromJson(Map<String, dynamic> json) =>
      NarrativeReport(
        id: json['id'] as int,
        dispatchId: json['dispatch_id'] as int,
        userId: json['user_id'] as int,
        originalFilename: json['original_filename'] as String,
        mimeType: json['mime_type'] as String?,
        fileSize: json['file_size'] as int?,
        userName: json['user']?['name'] as String?,
        createdAt: json['created_at'] != null
            ? DateTime.tryParse(json['created_at'] as String)
            : null,
      );

  String get fileSizeLabel {
    if (fileSize == null) return '';
    if (fileSize! < 1024) return '${fileSize}B';
    if (fileSize! < 1024 * 1024) return '${(fileSize! / 1024).toStringAsFixed(1)}KB';
    return '${(fileSize! / (1024 * 1024)).toStringAsFixed(1)}MB';
  }
}
