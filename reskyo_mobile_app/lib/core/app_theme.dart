import 'package:flutter/material.dart';

/// RESKYO brand tokens — translated from the Chapter III UI/UX design system.
/// Brand red + navy are the only hero colors; everything else is functional.
class RkColors {
  RkColors._();

  // Brand.
  static const Color primary = Color(0xFFE01D25); // RESKYO red — shield/pin
  static const Color primaryDeep = Color(0xFFA9131A);
  static const Color navy = Color(0xFF011A38); // deep navy — shield
  static const Color navyMid = Color(0xFF0C2C52);
  static const Color navyCard = Color(0xFF15375F);

  // Functional status accents.
  static const Color amber = Color(0xFFF5A623); // dispatch / pending
  static const Color teal = Color(0xFF26C6B0); // resolved / live status
  static const Color blue = Color(0xFF6B8AFF); // verify
  static const Color green = Color(0xFF2E7D32); // completed / available
  static const Color grey = Color(0xFF7A8699); // neutral
  static const Color purple = Color(0xFF7B5BFF); // en route

  // Light-mode surfaces (screen.light in the design system).
  static const Color canvas = Color(0xFFEEF2F8);
  static const Color card = Color(0xFFFFFFFF);
  static const Color ink = Color(0xFF132241);
  static const Color muted = Color(0xFF66758F);
  static const Color border = Color(0xFFE1E7F1);
  static const Color fieldFill = Color(0xFFF5F7FB);

  // Dark-mode surfaces (screen.dark in the design system).
  static const Color canvasDark = Color(0xFF080D18);
  static const Color cardDark = Color(0xFF101A2C);
  static const Color inkDark = Color(0xFFF2F5FA);
  static const Color mutedDark = Color(0xFF9AA7BD);
  static const Color borderDark = Color(0xFF22314D);
  static const Color fieldFillDark = Color(0xFF0C1524);

  // Typography family names (Space Grotesk = headings/data, Inter = body).
  static const String displayFont = 'Space Grotesk';
  static const String bodyFont = 'Inter';
}

/// Shared [TextTheme] built from the bundled Space Grotesk / Inter fonts.
/// No runtime fetch: families ship as app assets so the design renders
/// identically offline.
TextTheme rkTextTheme({required Color ink, required Color muted}) {
  const display = RkColors.displayFont;
  const body = RkColors.bodyFont;
  return TextTheme(
    displayLarge: const TextStyle(
        fontFamily: display, fontSize: 57, fontWeight: FontWeight.w700, letterSpacing: -0.02),
    displayMedium: TextStyle(
        fontFamily: display, fontSize: 45, fontWeight: FontWeight.w700, letterSpacing: -0.02, color: ink),
    displaySmall: TextStyle(fontFamily: display, fontSize: 36, fontWeight: FontWeight.w700, color: ink),
    headlineLarge: TextStyle(fontFamily: display, fontSize: 32, fontWeight: FontWeight.w700, color: ink),
    headlineMedium: TextStyle(fontFamily: display, fontSize: 28, fontWeight: FontWeight.w700, color: ink),
    headlineSmall: TextStyle(fontFamily: display, fontSize: 24, fontWeight: FontWeight.w600, color: ink),
    titleLarge: TextStyle(fontFamily: display, fontSize: 22, fontWeight: FontWeight.w600, color: ink),
    titleMedium: TextStyle(fontFamily: display, fontSize: 16, fontWeight: FontWeight.w600, color: ink),
    titleSmall: TextStyle(fontFamily: display, fontSize: 14, fontWeight: FontWeight.w600, color: ink),
    bodyLarge: TextStyle(fontFamily: body, fontSize: 16, color: ink, height: 1.5),
    bodyMedium: TextStyle(fontFamily: body, fontSize: 14, color: ink),
    bodySmall: TextStyle(fontFamily: body, fontSize: 12, color: muted),
    labelLarge: TextStyle(fontFamily: body, fontSize: 14, fontWeight: FontWeight.w700),
    labelMedium: TextStyle(fontFamily: body, fontSize: 12, fontWeight: FontWeight.w600),
    labelSmall: TextStyle(fontFamily: body, fontSize: 10.5, color: muted, letterSpacing: 0.1),
  );
}

/// Material 3 light theme tuned to the RESKYO design system.
ThemeData buildAppTheme() {
  final TextTheme textTheme = rkTextTheme(ink: RkColors.ink, muted: RkColors.muted);

  final colorScheme = ColorScheme.fromSeed(
    seedColor: RkColors.primary,
    brightness: Brightness.light,
  ).copyWith(
    primary: RkColors.primary,
    onPrimary: Colors.white,
    secondary: RkColors.navy,
    onSecondary: Colors.white,
    surface: RkColors.card,
    onSurface: RkColors.ink,
    outline: RkColors.border,
    outlineVariant: RkColors.border,
    error: RkColors.primary,
  );

  return ThemeData(
    useMaterial3: true,
    colorScheme: colorScheme,
    scaffoldBackgroundColor: RkColors.canvas,
    textTheme: textTheme,
    appBarTheme: AppBarTheme(
      backgroundColor: RkColors.navy,
      foregroundColor: Colors.white,
      elevation: 0,
      centerTitle: false,
      titleTextStyle: TextStyle(
        fontFamily: RkColors.displayFont,
        fontSize: 22,
        color: Colors.white,
        fontWeight: FontWeight.w700,
        letterSpacing: 0.02,
      ),
    ),
    cardTheme: const CardThemeData(
      color: RkColors.card,
      elevation: 0,
      margin: EdgeInsets.symmetric(horizontal: 16, vertical: 6),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.all(Radius.circular(13)),
        side: BorderSide(color: RkColors.border),
      ),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: RkColors.primary,
        foregroundColor: Colors.white,
        padding: const EdgeInsets.symmetric(vertical: 14),
        textStyle: const TextStyle(
            fontSize: 15, fontWeight: FontWeight.w700, fontFamily: RkColors.bodyFont),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: RkColors.navy,
        side: const BorderSide(color: RkColors.border),
        padding: const EdgeInsets.symmetric(vertical: 14),
        textStyle: const TextStyle(
            fontSize: 15, fontWeight: FontWeight.w600, fontFamily: RkColors.bodyFont),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(
        foregroundColor: RkColors.primary,
        textStyle: const TextStyle(
            fontSize: 13.5, fontWeight: FontWeight.w600, fontFamily: RkColors.bodyFont),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: RkColors.fieldFill,
      labelStyle: const TextStyle(
          color: RkColors.muted, fontFamily: RkColors.bodyFont, fontSize: 14),
      hintStyle: const TextStyle(
          color: RkColors.muted, fontFamily: RkColors.bodyFont, fontSize: 14),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: const BorderSide(color: RkColors.border),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: const BorderSide(color: RkColors.border),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: const BorderSide(color: RkColors.primary, width: 1.6),
      ),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: RkColors.card,
      surfaceTintColor: Colors.transparent,
      indicatorColor: RkColors.primary.withValues(alpha: 0.12),
      labelTextStyle: WidgetStateProperty.all(
        const TextStyle(
            fontSize: 11.5,
            fontWeight: FontWeight.w600,
            fontFamily: RkColors.bodyFont),
      ),
    ),
    snackBarTheme: const SnackBarThemeData(
      behavior: SnackBarBehavior.floating,
      backgroundColor: RkColors.navy,
    ),
    dividerColor: RkColors.border,
  );
}

/// Material 3 dark theme — the "screen.dark" half of the showcase design
/// system. Keeps the same brand red + amber + teal functional accents but
/// re-grounds every surface in the deep-navy glass palette.
ThemeData buildAppDarkTheme() {
  final TextTheme textTheme =
      rkTextTheme(ink: RkColors.inkDark, muted: RkColors.mutedDark);

  final colorScheme = ColorScheme.fromSeed(
    seedColor: RkColors.primary,
    brightness: Brightness.dark,
  ).copyWith(
    primary: RkColors.primary,
    onPrimary: Colors.white,
    secondary: RkColors.teal,
    onSecondary: RkColors.navy,
    surface: RkColors.cardDark,
    onSurface: RkColors.inkDark,
    outline: RkColors.borderDark,
    outlineVariant: RkColors.borderDark,
    error: RkColors.primary,
  );

  return ThemeData(
    useMaterial3: true,
    colorScheme: colorScheme,
    scaffoldBackgroundColor: RkColors.canvasDark,
    textTheme: textTheme,
    appBarTheme: AppBarTheme(
      backgroundColor: RkColors.navyMid,
      foregroundColor: Colors.white,
      elevation: 0,
      centerTitle: false,
      titleTextStyle: TextStyle(
        fontFamily: RkColors.displayFont,
        fontSize: 22,
        color: Colors.white,
        fontWeight: FontWeight.w700,
        letterSpacing: 0.02,
      ),
    ),
    cardTheme: CardThemeData(
      color: RkColors.cardDark,
      elevation: 0,
      margin: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(13),
        side: BorderSide(color: RkColors.borderDark),
      ),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: RkColors.primary,
        foregroundColor: Colors.white,
        padding: const EdgeInsets.symmetric(vertical: 14),
        textStyle: const TextStyle(
            fontSize: 15, fontWeight: FontWeight.w700, fontFamily: RkColors.bodyFont),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: RkColors.inkDark,
        side: const BorderSide(color: RkColors.borderDark),
        padding: const EdgeInsets.symmetric(vertical: 14),
        textStyle: const TextStyle(
            fontSize: 15, fontWeight: FontWeight.w600, fontFamily: RkColors.bodyFont),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(10)),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(
        foregroundColor: RkColors.primary,
        textStyle: const TextStyle(
            fontSize: 13.5, fontWeight: FontWeight.w600, fontFamily: RkColors.bodyFont),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: RkColors.fieldFillDark,
      labelStyle: const TextStyle(
          color: RkColors.mutedDark, fontFamily: RkColors.bodyFont, fontSize: 14),
      hintStyle: const TextStyle(
          color: RkColors.mutedDark, fontFamily: RkColors.bodyFont, fontSize: 14),
      border: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: const BorderSide(color: RkColors.borderDark),
      ),
      enabledBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: const BorderSide(color: RkColors.borderDark),
      ),
      focusedBorder: OutlineInputBorder(
        borderRadius: BorderRadius.circular(10),
        borderSide: const BorderSide(color: RkColors.primary, width: 1.6),
      ),
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: RkColors.cardDark,
      surfaceTintColor: Colors.transparent,
      indicatorColor: RkColors.primary.withValues(alpha: 0.2),
      labelTextStyle: WidgetStateProperty.all(
        const TextStyle(
            fontSize: 11.5,
            fontWeight: FontWeight.w600,
            fontFamily: RkColors.bodyFont),
      ),
    ),
    snackBarTheme: const SnackBarThemeData(
      behavior: SnackBarBehavior.floating,
      backgroundColor: RkColors.navyMid,
    ),
    dividerColor: RkColors.borderDark,
  );
}

/// Horizontal red→red-deep gradient used by primary action buttons.
LinearGradient rkGradientPrimary() =>
    const LinearGradient(colors: [RkColors.primary, RkColors.primaryDeep]);

/// Hero navy gradient used for headers / hero panels.
LinearGradient rkGradientNavy() =>
    const LinearGradient(colors: [RkColors.navyMid, RkColors.navy]);

/// Semantic surface/token lookup that adapts to the active brightness.
/// Screens use these instead of the bare light-mode constants so the
/// showcase's dark mode stays consistent everywhere.
extension RkContext on BuildContext {
  Brightness get _brightness => Theme.of(this).brightness;

  bool get isDark => _brightness == Brightness.dark;

  Color get rkCanvas => isDark ? RkColors.canvasDark : RkColors.canvas;

  Color get rkCard => isDark ? RkColors.cardDark : RkColors.card;

  Color get rkInk => isDark ? RkColors.inkDark : RkColors.ink;

  Color get rkMuted => isDark ? RkColors.mutedDark : RkColors.muted;

  Color get rkBorder => isDark ? RkColors.borderDark : RkColors.border;

  Color get rkFieldFill =>
      isDark ? RkColors.fieldFillDark : RkColors.fieldFill;

  Color get rkNavy => isDark ? RkColors.navyMid : RkColors.navy;
}
