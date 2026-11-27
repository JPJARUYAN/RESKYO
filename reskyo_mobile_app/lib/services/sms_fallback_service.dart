import 'package:url_launcher/url_launcher.dart';

import '../core/api_config.dart';

typedef SmsLauncher = Future<bool> Function(Uri uri);

/// Chapter II 2.5.1.16 / 2.5.2.5 / 2.5.3.6 / 2.5.4.4 — offline SMS reporting.
///
/// When the device has no mobile data the resident or responder can hand the
/// report to the phone's built-in SMS app, pre-filled with the same structured
/// payload the SMS gateway parses on the server:
///
/// `RESKYO|<type-slug>|<lat>|<lng>|<client-uuid>|<description>`
///
/// The client UUID is the one already stored in the offline queue, so if the
/// report is also synced later the server reconciles both into one incident
/// instead of creating a duplicate.
class SmsFallbackService {
  SmsFallbackService({
    String? gatewayNumber,
    SmsLauncher? launcher,
  })  : _number = (gatewayNumber ?? ApiConfig.smsGatewayNumber).trim(),
        _launcher = launcher ?? _launch;

  /// App-wide instance wired to the configured gateway number.
  static final SmsFallbackService instance = SmsFallbackService();

  /// Maximum description length kept in the SMS so the text stays within the
  /// usual single/dual message budget.
  static const int maxDescriptionLength = 140;

  final String _number;
  final SmsLauncher _launcher;

  String get gatewayNumber => _number;

  bool get isConfigured => _number.isNotEmpty;

  /// Builds the structured message body understood by [InboundSmsService].
  String buildBody({
    required String typeSlug,
    required double latitude,
    required double longitude,
    required String clientReference,
    required String description,
  }) {
    final clean = description
        .replaceAll(RegExp(r'[\r\n]+'), ' ')
        .replaceAll('|', '/')
        .replaceAll(RegExp(r'\s+'), ' ')
        .trim();

    final trimmed = clean.length > maxDescriptionLength
        ? clean.substring(0, maxDescriptionLength).trim()
        : clean;

    return 'RESKYO|$typeSlug|${latitude.toStringAsFixed(5)}|'
        '${longitude.toStringAsFixed(5)}|$clientReference|$trimmed';
  }

  Uri buildUri({
    required String typeSlug,
    required double latitude,
    required double longitude,
    required String clientReference,
    required String description,
  }) {
    final body = buildBody(
      typeSlug: typeSlug,
      latitude: latitude,
      longitude: longitude,
      clientReference: clientReference,
      description: description,
    );

    return Uri(
      scheme: 'sms',
      path: _number,
      queryParameters: {'body': body},
    );
  }

  /// Opens the SMS composer. Returns false when no gateway number is
  /// configured or the platform refused to launch the SMS app.
  Future<bool> send({
    required String typeSlug,
    required double latitude,
    required double longitude,
    required String clientReference,
    required String description,
  }) async {
    if (!isConfigured) return false;

    return _launcher(buildUri(
      typeSlug: typeSlug,
      latitude: latitude,
      longitude: longitude,
      clientReference: clientReference,
      description: description,
    ));
  }

  static Future<bool> _launch(Uri uri) =>
      launchUrl(uri, mode: LaunchMode.externalApplication);
}
