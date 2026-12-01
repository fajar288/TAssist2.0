import 'dart:typed_data';

void triggerWebDownload(
  Uint8List bytes,
  String filename,
  String mimeType,
) {
  throw UnsupportedError('Web download is only supported on Flutter Web.');
}
