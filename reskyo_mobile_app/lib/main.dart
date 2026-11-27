import 'package:flutter/material.dart';

import 'app.dart';
import 'core/api_client.dart';
import 'core/api_config.dart';
import 'core/secure_storage.dart';
import 'providers/lookup_provider.dart';
import 'providers/prone_area_provider.dart';
import 'providers/responder_provider.dart';
import 'providers/resident_provider.dart';
import 'providers/session_provider.dart';
import 'providers/theme_provider.dart';
import 'services/auth_service.dart';
import 'services/dispatch_service.dart';
import 'services/fcm_service.dart';
import 'services/incident_service.dart';
import 'services/lookup_service.dart';
import 'services/offline_sync_service.dart';
import 'services/prone_area_service.dart';
import 'services/responder_service.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();

  final fcm = FcmService.instance;
  await fcm.init();

  final storedBaseUrl = await SecureStorage.instance.readApiBaseUrl();
  final lastCompiled = await SecureStorage.instance.readLastCompiledBaseUrl();
  final compiled = ApiConfig.defaultBaseUrl;
  if (storedBaseUrl != null &&
      storedBaseUrl.trim().isNotEmpty &&
      lastCompiled == compiled) {
    // The build's default hasn't changed since the user last saved a custom
    // server address, so honor their override (e.g. a LAN IP).
    ApiConfig.baseUrl = storedBaseUrl.trim();
  } else {
    // The APK was (re)built against a different base URL (e.g. a fresh quick
    // tunnel): adopt the compiled default and refresh what we persist so a
    // manual override only survives while the build default is unchanged.
    ApiConfig.baseUrl = compiled;
    await SecureStorage.instance.writeApiBaseUrl(compiled);
    await SecureStorage.instance.writeLastCompiledBaseUrl(compiled);
  }

  final api = ApiClient.instance;
  final authService = AuthService(api);
  final incidentService = IncidentService(api);
  final lookupService = LookupService(api);
  final dispatchService = DispatchService(api);
  final responderService = ResponderService(api);
  final proneAreaService = ProneAreaService(api);

  final syncService = OfflineSyncService(incidentService: incidentService)
    ..start();

  final session = SessionProvider(authService: authService, fcmService: fcm);
  fcm.onTokenRegistered = (token) {
    if (session.isAuthenticated) {
      // Best-effort re-registration on token refresh.
      authService.registerDeviceToken(token: token);
    }
  };

  await session.restore();

  // Flush anything captured while the app was closed.
  if (session.isAuthenticated) await syncService.sync();

  runApp(
    ReskyoApp(
      session: session,
      lookup: LookupProvider(lookupService: lookupService),
      resident: ResidentProvider(
        incidentService: incidentService,
        syncService: syncService,
      ),
      responder: ResponderProvider(
        dispatchService: dispatchService,
        responderService: responderService,
      ),
      proneArea: ProneAreaProvider(proneAreaService: proneAreaService),
      fcm: fcm,
      theme: ThemeProvider(),
    ),
  );
}
