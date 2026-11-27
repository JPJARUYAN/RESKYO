import 'package:flutter/material.dart';

import '../../core/api_client.dart';
import '../../core/api_config.dart';
import '../../core/secure_storage.dart';

/// Editable "Server address" tile so the app can be pointed at any reachable
/// backend (a LAN IP, a public tunnel URL, etc.) without rebuilding. The value
/// is applied to [ApiClient] immediately and persisted for next launch.
///
/// Shown on the login screen (reachable before authentication) and in the
/// resident/responder profiles.
class ServerUrlTile extends StatelessWidget {
  const ServerUrlTile({super.key});

  Future<void> _edit(BuildContext context) async {
    final controller = TextEditingController(text: ApiConfig.baseUrl);

    final saved = await showDialog<String>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Server address'),
        content: TextField(
          controller: controller,
          autofocus: true,
          autocorrect: false,
          enableSuggestions: false,
          keyboardType: TextInputType.url,
          decoration: const InputDecoration(
            labelText: 'API base URL',
            hintText: 'http://192.168.1.10:8000',
            helperText: 'http:// or https:// URL of the RESKYO backend',
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(controller.text.trim()),
            child: const Text('Save'),
          ),
        ],
      ),
    );
    controller.dispose();

    if (saved == null || saved.isEmpty || saved == ApiConfig.baseUrl) return;

    ApiConfig.baseUrl = saved;
    ApiClient.instance.updateBaseUrl(saved);
    await SecureStorage.instance.writeApiBaseUrl(saved);

    if (context.mounted) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Server set to $saved')),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return ListTile(
      leading: const Icon(Icons.cloud_outlined),
      title: const Text(
        'Server address',
        style: TextStyle(fontWeight: FontWeight.w600),
      ),
      subtitle: Text(
        ApiConfig.baseUrl,
        style: const TextStyle(fontSize: 12),
      ),
      trailing: const Icon(Icons.edit_outlined, size: 18),
      onTap: () => _edit(context),
    );
  }
}
