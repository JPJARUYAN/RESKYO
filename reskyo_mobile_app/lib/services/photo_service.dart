import 'dart:io';

import 'package:flutter/foundation.dart';
import 'package:image_picker/image_picker.dart';
import 'package:path/path.dart' as p;
import 'package:path_provider/path_provider.dart';

/// Camera-only photo capture (Phase 6 requires a photo with every report).
/// The picker's temp copy is moved into the app documents dir so the file
/// survives the phone being offline while the queue waits to flush.
class PhotoService {
  PhotoService._();

  static PhotoService? _debugOverride;

  static final PhotoService _realInstance = PhotoService._();

  static PhotoService get instance => _debugOverride ?? _realInstance;

  /// Test seam: replace the platform-backed singleton in widget/unit tests.
  @visibleForTesting
  static set debugOverride(PhotoService? service) => _debugOverride = service;

  final _picker = ImagePicker();

  /// Opens the camera. Returns the persistent path of the captured photo,
  /// or null if the user backed out.
  Future<String?> capture() async {
    final XFile? shot = await _picker.pickImage(
      source: ImageSource.camera,
      imageQuality: 80,
      maxWidth: 1920,
      maxHeight: 1920,
    );
    if (shot == null) return null;

    final dir = await getApplicationDocumentsDirectory();
    final photosDir = Directory(p.join(dir.path, 'pending_photos'));
    if (!photosDir.existsSync()) photosDir.createSync(recursive: true);

    final fileName =
        '${DateTime.now().millisecondsSinceEpoch}${p.extension(shot.path)}';
    final target = p.join(photosDir.path, fileName);
    await File(shot.path).copy(target);
    return target;
  }

  Future<void> delete(String path) async {
    try {
      final file = File(path);
      if (await file.exists()) await file.delete();
    } catch (_) {}
  }
}
