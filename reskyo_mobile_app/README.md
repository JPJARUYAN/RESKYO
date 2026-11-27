# RESKYO Mobile App

Resident + volunteer responder Flutter app for the RESKYO emergency response
system. See `../docs/` for the thesis docs and UAT materials.

## Backend connectivity (which network the app talks to)

The API base URL is compiled in at build time. It defaults to the **Android
emulator loopback only** (`http://10.0.2.2:8000`), so a real device needs an
explicit override:

```bash
# Dev over USB (current workflow): app reaches the host backend via adb reverse
adb reverse tcp:8000 tcp:8000
flutter run --dart-define=API_BASE_URL=http://127.0.0.1:8000

# Field test on office LAN / WiFi: backend runs on the CDRRMO machine (LAN IP)
flutter build apk --release --dart-define=API_BASE_URL=http://<CDRRMO-PC-LAN-IP>:8000
adb install build/app/outputs/flutter-apk/app-release.apk

# Mobile-data (SIM) field run: the backend must be reachable from the public
# internet (port-forwarded/public IP/tunnel). Rebuild with that address.
```

Notes:

- The app allows cleartext HTTP (`android:usesCleartextTraffic="true"`) so the
  LAN backend needs no TLS.
- The **Map** buttons open the incident in Google Maps
  (`https://www.google.com/maps/search/?api=1&query=lat,lng`) — these need an
  internet connection on the phone (any WiFi/SIM), not the backend.
- Every network hop (WiFi ↔ SIM ↔ office LAN) only requires that the address
  baked into the APK is reachable from the phone.

## Getting Started

A few resources to get you started if this is your first Flutter project:

- [Lab: Write your first Flutter app](https://docs.flutter.dev/get-started/codelab)
- [Cookbook: Useful Flutter samples](https://docs.flutter.dev/cookbook)

For help getting started with Flutter development, view the
[online documentation](https://docs.flutter.dev/), which offers tutorials,
samples, guidance on mobile development, and a full API reference.
