plugins {
    id("com.android.application")
    id("kotlin-android")
    // The Flutter Gradle Plugin must be applied after the Android and Kotlin Gradle plugins.
    id("dev.flutter.flutter-gradle-plugin")
    // Generates the Firebase config resource from app/google-services.json.
    id("com.google.gms.google-services")
}

// The project sits under a non-ASCII (OneDrive) path. Native build tools
// (impellerc shader compiler, CMake/ninja, AGP incremental I/O) fail on such
// paths, so emit all build output to an ASCII directory instead.
val reskyoBuildRoot =
    (System.getenv("LOCALAPPDATA") ?: "C:\\reskyo_build") + "\\Temp\\reskyo_mobile_build"

android {
    namespace = "com.reskyo.mobile_app"
    compileSdk = flutter.compileSdkVersion
    ndkVersion = flutter.ndkVersion

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }

    kotlinOptions {
        jvmTarget = JavaVersion.VERSION_11.toString()
    }

    defaultConfig {
        // TODO: Specify your own unique Application ID (https://developer.android.com/studio/build/application-id.html).
        applicationId = "com.reskyo.mobile_app"
        // You can update the following values to match your application needs.
        // For more information, see: https://flutter.dev/to/review-gradle-config.
        // flutter_secure_storage, connectivity_plus & image_picker require 23+.
        minSdk = 24
        targetSdk = flutter.targetSdkVersion
        versionCode = flutter.versionCode
        versionName = flutter.versionName
    }

    buildTypes {
        release {
            // TODO: Add your own signing config for the release build.
            // Signing with the debug keys for now, so `flutter run --release` works.
            signingConfig = signingConfigs.getByName("debug")
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro",
            )
        }
    }

    externalNativeBuild {
        cmake {
            buildStagingDirectory = file("$reskyoBuildRoot/.cxx")
        }
    }
}

flutter {
    source = "../.."
}

// Build output goes to an ASCII dir: the tool expects <project>/build/app/outputs/flutter-apk,
// which resolves through the build/ junction to <temp>/app/outputs/flutter-apk.
buildDir = file("$reskyoBuildRoot/app")
