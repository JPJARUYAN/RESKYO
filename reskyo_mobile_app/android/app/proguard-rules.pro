# R8: the Flutter embedding reflectively checks androidx.window (foldable/extension
# support). Those classes are runtime-optional, so R8 must not fail on them.
-dontwarn androidx.window.**
-keep class androidx.window.** { *; }
