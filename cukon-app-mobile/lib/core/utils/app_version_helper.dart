import 'package:package_info_plus/package_info_plus.dart';

class AppVersionHelper {
  AppVersionHelper._();

  static Future<String>? _version;

  static Future<String> getVersion() {
    return _version ??= PackageInfo.fromPlatform().then(
      (packageInfo) => packageInfo.version,
    );
  }
}
