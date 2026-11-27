import 'package:flutter/material.dart';

/// Opens a fullscreen, pinch-zoomable viewer for a network image.
void showFullscreenPhoto(BuildContext context, {required String url, String? title}) {
  Navigator.of(context).push(
    MaterialPageRoute(
      builder: (_) => FullscreenPhotoViewer(url: url, title: title),
    ),
  );
}

class FullscreenPhotoViewer extends StatelessWidget {
  const FullscreenPhotoViewer({super.key, required this.url, this.title});

  final String url;
  final String? title;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.black,
      appBar: AppBar(
        backgroundColor: Colors.black,
        foregroundColor: Colors.white,
        elevation: 0,
        title: Text(title ?? 'Photo'),
      ),
      body: InteractiveViewer(
        minScale: 1,
        maxScale: 5,
        child: SizedBox.expand(
          child: Image.network(
            url,
            fit: BoxFit.contain,
            loadingBuilder: (_, child, progress) => progress == null
                ? child
                : const Center(
                    child: CircularProgressIndicator(color: Colors.white70),
                  ),
            errorBuilder: (_, __, ___) => const Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Icon(Icons.broken_image_outlined,
                      color: Colors.white54, size: 64),
                  SizedBox(height: 8),
                  Text('Could not load photo',
                      style: TextStyle(color: Colors.white54)),
                ],
              ),
            ),
          ),
        ),
      ),
    );
  }
}
