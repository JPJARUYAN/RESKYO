// Basic smoke test for the RESKYO app shell.

import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:google_fonts/google_fonts.dart';

import 'package:reskyo_mobile_app/core/app_theme.dart';
import 'package:reskyo_mobile_app/models/status_catalog.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  GoogleFonts.config.allowRuntimeFetching = false;

  test('brand theme is built with the RESKYO primary', () {
    final theme = buildAppTheme();
    expect(theme.colorScheme.primary, const Color(0xFFE01D25));
    expect(theme.useMaterial3, isTrue);
  });

  test('status catalog maps Phase 0 vocabularies', () {
    expect(StatusCatalog.resident('pending_verification').label, 'Pending Verification');
    expect(StatusCatalog.resident('dispatched').label, 'Dispatched');
    expect(StatusCatalog.resident('ongoing').label, 'Ongoing');
    expect(StatusCatalog.resident('resolved').label, 'Resolved');

    expect(StatusCatalog.dispatch('assigned').label, 'Assigned');
    expect(StatusCatalog.dispatch('en_route').label, 'En Route');
    expect(StatusCatalog.dispatch('incident_completed').label, 'Incident Completed');

    expect(StatusCatalog.availability('available').label, 'Available');
  });
}
