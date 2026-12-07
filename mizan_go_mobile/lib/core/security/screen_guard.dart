import 'package:flutter/widgets.dart';
import 'package:no_screenshot/no_screenshot.dart';

/// Blocks screenshots and screen recording while any part of the app asks
/// for it: FLAG_SECURE on Android, a secure layer over the window on iOS.
///
/// Each open page that shows sensitive numbers holds a claim; the screen is
/// capturable again only once the last one lets go.
class ScreenGuard {
  ScreenGuard._();

  static var _claims = 0;
  static var _blocked = false;

  // Calls to the platform run one after another, so the latest state wins
  static Future<void> _queue = Future.value();

  @visibleForTesting
  static void reset() {
    _claims = 0;
    _blocked = false;
    _queue = Future.value();
  }

  static void claim() {
    _claims++;
    _sync();
  }

  static void release() {
    if (_claims == 0) return;
    _claims--;
    _sync();
  }

  static void _sync() {
    _queue = _queue.then((_) async {
      final block = _claims > 0;
      if (block == _blocked) return;
      try {
        if (block) {
          await NoScreenshot.instance.screenshotOff();
        } else {
          await NoScreenshot.instance.screenshotOn();
        }
        _blocked = block;
      } catch (error) {
        // No plugin in widget tests or on unsupported platforms
        debugPrint('Screen guard failed: $error');
      }
    });
  }
}

/// Keeps screenshots and recording blocked while [child] is on screen and
/// [enabled] holds.
class SecureArea extends StatefulWidget {
  const SecureArea({super.key, this.enabled = true, required this.child});

  final bool enabled;
  final Widget child;

  @override
  State<SecureArea> createState() => _SecureAreaState();
}

class _SecureAreaState extends State<SecureArea> {
  @override
  void initState() {
    super.initState();
    if (widget.enabled) ScreenGuard.claim();
  }

  @override
  void didUpdateWidget(SecureArea old) {
    super.didUpdateWidget(old);
    if (widget.enabled == old.enabled) return;
    widget.enabled ? ScreenGuard.claim() : ScreenGuard.release();
  }

  @override
  void dispose() {
    if (widget.enabled) ScreenGuard.release();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => widget.child;
}
