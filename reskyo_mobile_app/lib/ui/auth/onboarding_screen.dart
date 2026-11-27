import 'package:flutter/material.dart';

import '../../core/app_theme.dart';
import '../../core/reskyo_logo.dart';
import '../../core/secure_storage.dart';

/// First-run onboarding — three slides mirroring the Chapter III showcase:
/// fast reporting, automatic GPS, and the responder network. Shown once before
/// the login screen.
class OnboardingStore {
  OnboardingStore._();

  static final OnboardingStore instance = OnboardingStore._();

  Future<bool> hasSeen() => SecureStorage.instance.hasSeenOnboarding();

  Future<void> markSeen() => SecureStorage.instance.markOnboardingSeen();
}

class OnboardingScreen extends StatefulWidget {
  const OnboardingScreen({super.key, required this.onDone});

  final Future<void> Function() onDone;

  @override
  State<OnboardingScreen> createState() => _OnboardingScreenState();
}

class _OnboardingScreenState extends State<OnboardingScreen> {
  final _controller = PageController();
  int _page = 0;

  static const _slides = [
    (
      icon: Icons.sos,
      iconColor: RkColors.primary,
      iconBg: Color(0xFFFFE9EA),
      title: 'Report emergencies in seconds',
      body: 'Help finds you faster. Report an incident and the CDRRMO is notified immediately.',
    ),
    (
      icon: Icons.gps_fixed,
      iconColor: RkColors.teal,
      iconBg: Color(0xFFE1F7F3),
      title: 'Location captured automatically',
      body: 'Your exact GPS location is captured the moment you submit a report.',
    ),
    (
      icon: Icons.local_police,
      iconColor: RkColors.amber,
      iconBg: Color(0xFFFFF3DF),
      title: 'Nearby responders deployed',
      body: 'Volunteer responders near you are matched and dispatched to the scene.',
    ),
  ];

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final dark = Theme.of(context).brightness == Brightness.dark;
    return Scaffold(
      body: SafeArea(
        child: Column(
          children: [
            Expanded(
              child: PageView.builder(
                controller: _controller,
                itemCount: _slides.length,
                onPageChanged: (i) => setState(() => _page = i),
                itemBuilder: (context, index) {
                  final slide = _slides[index];
                  return Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 32),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      crossAxisAlignment: CrossAxisAlignment.stretch,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.center,
                          children: [
                            Container(
                              width: 38,
                              height: 38,
                              padding: const EdgeInsets.all(6),
                              decoration: BoxDecoration(
                                color: RkColors.navy,
                                borderRadius: BorderRadius.circular(11),
                              ),
                              child: const ReskyoMark(size: 26),
                            ),
                            const SizedBox(width: 10),
                            Text(
                              'RESKYO',
                              style: TextStyle(
                                fontFamily: RkColors.displayFont,
                                fontSize: 20,
                                fontWeight: FontWeight.w700,
                                letterSpacing: 3,
                                color: dark ? RkColors.inkDark : RkColors.navy,
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 44),
                        Container(
                          width: 108,
                          height: 108,
                          alignment: Alignment.center,
                          decoration: BoxDecoration(
                            color: slide.iconBg,
                            borderRadius: BorderRadius.circular(30),
                          ),
                          child: Icon(slide.icon,
                              size: 48, color: slide.iconColor),
                        ),
                        const SizedBox(height: 30),
                        Text(
                          slide.title,
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontFamily: RkColors.displayFont,
                            fontSize: 24,
                            fontWeight: FontWeight.w700,
                            height: 1.2,
                            color: dark ? RkColors.inkDark : RkColors.ink,
                          ),
                        ),
                        const SizedBox(height: 12),
                        Text(
                          slide.body,
                          textAlign: TextAlign.center,
                          style: TextStyle(
                            fontFamily: RkColors.bodyFont,
                            fontSize: 15,
                            height: 1.5,
                            color: dark ? RkColors.mutedDark : RkColors.muted,
                          ),
                        ),
                      ],
                    ),
                  );
                },
              ),
            ),
            Row(
              mainAxisAlignment: MainAxisAlignment.center,
              children: List.generate(_slides.length, (i) {
                final active = i == _page;
                return AnimatedContainer(
                  duration: const Duration(milliseconds: 250),
                  margin: const EdgeInsets.symmetric(horizontal: 4),
                  width: active ? 22 : 8,
                  height: 8,
                  decoration: BoxDecoration(
                    color: active ? RkColors.primary : RkColors.border,
                    borderRadius: BorderRadius.circular(4),
                  ),
                );
              }),
            ),
            const SizedBox(height: 22),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 32),
              child: FilledButton(
                onPressed: _page < _slides.length - 1
                    ? () => _controller.nextPage(
                          duration: const Duration(milliseconds: 300),
                          curve: Curves.easeOut,
                        )
                    : widget.onDone,
                child: Text(_page < _slides.length - 1 ? 'Next' : 'Get Started'),
              ),
            ),
            const SizedBox(height: 18),
            Text(
              'Powered by the Digos City CDRRMO network',
              style: TextStyle(
                fontFamily: RkColors.bodyFont,
                fontSize: 12,
                color: dark ? RkColors.mutedDark : RkColors.muted,
              ),
            ),
            const SizedBox(height: 16),
          ],
        ),
      ),
    );
  }
}
