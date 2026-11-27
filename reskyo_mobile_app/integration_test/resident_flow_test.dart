import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:integration_test/integration_test.dart';
import 'package:reskyo_mobile_app/main.dart' as app;
import 'package:reskyo_mobile_app/ui/auth/onboarding_screen.dart';

/// End-to-end device test for the resident flow against the live backend:
/// login -> Profile tab (stats + account) -> logout back to the login screen.
/// Driven by real taps/finds on the running app; no vision needed.
void main() {
  IntegrationTestWidgetsFlutterBinding.ensureInitialized();

  const residentEmail = 'resident@reskyo.test';
  const residentPassword = 'password';

  Future<void> pumpUntil(
    WidgetTester tester,
    Finder finder, {
    Duration timeout = const Duration(seconds: 25),
  }) async {
    final end = DateTime.now().add(timeout);
    while (DateTime.now().isBefore(end)) {
      await tester.pump(const Duration(milliseconds: 250));
      if (finder.evaluate().isNotEmpty) return;
    }
    fail('Timed out waiting for: $finder');
  }

  Future<void> login(WidgetTester tester) async {
    final fields = find.byType(TextFormField);
    expect(fields, findsWidgets);
    await tester.enterText(fields.at(0), residentEmail);
    await tester.enterText(fields.at(1), residentPassword);
    await tester.pump();
    await tester.tap(find.text('Log In'));
    await pumpUntil(tester, find.text('Profile'));
  }

  Future<void> openProfile(WidgetTester tester) async {
    await pumpUntil(tester, find.text('Profile'));
    await tester.tap(find.text('Profile'));
    await pumpUntil(tester, find.text('My activity'));
  }

  Future<void> logout(WidgetTester tester) async {
    await pumpUntil(tester, find.text('Log out'));
    await tester.tap(find.text('Log out'));
    await pumpUntil(tester, find.text('Log out of RESKYO?'));
    await tester.tap(find.widgetWithText(FilledButton, 'Log out'));
    await pumpUntil(tester, find.widgetWithText(FilledButton, 'Log In'));
  }

  testWidgets('resident login -> profile stats -> logout', (tester) async {
    await OnboardingStore.instance.markSeen();
    await app.main();
    await tester.pump();

    // Fresh install shows onboarding-gated login; a preserved session lands
    // straight on the resident shell. Normalize to a logged-out login screen.
    if (find.text('Log In').evaluate().isEmpty) {
      if (find.text('Profile').evaluate().isNotEmpty) {
        await openProfile(tester);
        await logout(tester);
      } else {
        await pumpUntil(tester, find.text('Log In'));
      }
    }
    expect(find.widgetWithText(FilledButton, 'Log In'), findsOneWidget);

    await login(tester);

    await openProfile(tester);

    // Account header + reporting stats from the Phase 0 Reporter spec.
    expect(find.text('Resident'), findsWidgets);
    expect(find.text('My activity'), findsOneWidget);
    expect(find.text('Active'), findsOneWidget);
    expect(find.text('Pending'), findsOneWidget);
    expect(find.text('Resolved'), findsOneWidget);
    expect(find.text('Account'), findsOneWidget);
    expect(find.text('Name'), findsOneWidget);
    expect(find.text('Email'), findsOneWidget);
    expect(find.text('Role'), findsOneWidget);
    expect(find.text('Log out'), findsOneWidget);

    await logout(tester);

    // Back on the login screen, session fully cleared.
    expect(find.widgetWithText(FilledButton, 'Log In'), findsOneWidget);
    expect(find.text('Log in to continue'), findsOneWidget);
    expect(find.text('Profile'), findsNothing);
  });
}
